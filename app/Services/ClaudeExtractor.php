<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\BadRequestException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use App\Exceptions\ExtractionFailed;

/**
 * Sends the biodata to Claude and gets the details back as JSON that
 * always follows FIELDS (structured outputs). Values are returned as
 * written in the biodata; matching to our lists happens in LookupMatcher.
 */
class ClaudeExtractor
{
    public const FIELDS = [
        'first_name' => 'Given name of the person the biodata is for',
        'middle_name' => "Middle name (usually father's first name in Maharashtra)",
        'last_name' => 'Surname',
        'gender' => 'Male or Female. Infer from words like groom/vadhu/var, son/daughter, or the name',
        'dob' => 'Date of birth as YYYY-MM-DD',
        'birth_time' => 'Birth time as written, e.g. 06:45 AM',
        'birth_place' => 'Place of birth',
        'height' => "Height exactly as written, e.g. 5' 8\" or 172 cm",
        'marital_status' => 'Never married, divorced, widowed... as written',
        'religion' => 'Religion',
        'caste' => 'Caste as written',
        'sub_caste' => 'Sub-caste',
        'gotra' => 'Gotra',
        'mother_tongue' => 'Mother tongue',
        'education' => 'Highest degree as written, e.g. B.E. Computer',
        'education_details' => 'College, university, other qualifications',
        'occupation' => 'Job title or type of work',
        'occupation_details' => 'Company, employer, place of work',
        'income' => 'Income exactly as written, including per month / per year',
        'father_name' => "Father's full name",
        'father_occupation' => "Father's occupation",
        'mother_name' => "Mother's full name",
        'mother_occupation' => "Mother's occupation",
        'brothers' => 'Brothers and whether married, short',
        'sisters' => 'Sisters and whether married, short',
        'family_details' => 'Other family details: uncles, relatives, property, native place',
        'state' => 'State the family lives in',
        'district' => 'District',
        'city' => 'City, town or village',
        'mobile' => 'Mobile number, digits only with country code if written',
        'email' => 'Email address',
        'address' => 'Postal address',
        'rashi' => 'Rashi / moon sign',
        'nakshatra' => 'Nakshatra',
        'manglik' => 'Manglik status: Yes / No / Anshik as written',
        'about' => 'Short description about the person, hobbies, nature',
        'partner_expectations' => 'What they expect in a partner',
    ];

    private const SYSTEM_PROMPT = <<<'TXT'
        You read Indian matrimonial biodatas and copy their details into a form.

        Rules:
        - The biodata may be in English, Marathi, Hindi or a mix. Write every value in English.
          Transliterate names and places into English letters (e.g. राहुल -> Rahul), don't translate them.
        - Use null for anything the biodata does not mention. Never guess or invent a value.
        - Keep values short. Copy height and income exactly as written; another system converts them.
        - The person is the bride or groom the biodata is for, not a parent or relative.
        - Set is_biodata to false if the document is clearly not a marriage biodata.

        One file can hold more than one biodata:
        - Each different bride or groom is one entry in "people", in reading order.
        - One person's biodata spread over several pages is still one entry.
        - Never mix details from different people. If you can't tell whose a detail is, leave it null.
        - Return at most 5 people. If there are more, set more_than_five to true.
        - Give each person a short label so staff can find them, e.g. "Rahul Patil, page 2" or "Top left photo".
        TXT;

    public function __construct(private Client $client)
    {
    }

    /** Tokens used by the last extract() call, saved for cost tracking. */
    public array $lastUsage = ['input' => 0, 'output' => 0];

    /** True when the last file had more people than we read. */
    public bool $lastHadMore = false;

    /**
     * @param  array  $content  Content block from BiodataReader
     * @return list<array<string, ?string>>  One entry per person, each with a 'label'
     */
    public function extract(array $content, ?string $model = null): array
    {
        try {
            $message = $this->client->beta->messages->create(
                model: $model ?? config('agent.anthropic.model'),
                maxTokens: 16000,
                system: self::SYSTEM_PROMPT,
                messages: [[
                    'role' => 'user',
                    'content' => [$content, ['type' => 'text', 'text' => 'Fill in the form for every biodata in this file.']],
                ]],
                outputConfig: [
                    'effort' => config('agent.anthropic.effort'),
                    'format' => ['type' => 'json_schema', 'schema' => $this->schema()],
                ],
                // If the model declines, the API retries on a fallback model in the same call
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AuthenticationException|PermissionDeniedException) {
            throw new ExtractionFailed('The AI service is not set up correctly. Please contact the admin.');
        } catch (BadRequestException $e) {
            report($e);
            throw new ExtractionFailed('The AI could not open this file. Try a clearer photo or a PDF.');
        }
        // Rate limits, timeouts and server errors are left to bubble up so the job retries.

        $this->lastUsage = [
            'input' => $message->usage->inputTokens
                + ($message->usage->cacheReadInputTokens ?? 0)
                + ($message->usage->cacheCreationInputTokens ?? 0),
            'output' => $message->usage->outputTokens,
        ];

        if ($message->stopReason === 'refusal') {
            throw new ExtractionFailed('The AI could not process this file.');
        }
        if ($message->stopReason === 'max_tokens') {
            throw new ExtractionFailed('This biodata is too long to read in one go.');
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $data = json_decode($block->text, true);
                break;
            }
        }

        if (! is_array($data ?? null)) {
            throw new \RuntimeException('Claude returned no JSON.');
        }
        $people = array_slice($data['people'] ?? [], 0, config('agent.limits.max_people_per_file'));

        if (($data['is_biodata'] ?? true) === false || $people === []) {
            throw new ExtractionFailed("This file doesn't look like a biodata. Please check you uploaded the right file.");
        }

        $this->lastHadMore = (bool) ($data['more_than_five'] ?? false)
            || count($data['people']) > config('agent.limits.max_people_per_file');

        return array_map(
            fn (array $person) => array_map(fn ($v) => is_string($v) && trim($v) !== '' ? trim($v) : null, $person),
            $people,
        );
    }

    private function schema(): array
    {
        $person = ['label' => ['type' => 'string', 'description' => 'Short label to find this person in the file']];
        foreach (self::FIELDS as $name => $description) {
            $person[$name] = ['type' => ['string', 'null'], 'description' => $description];
        }

        return [
            'type' => 'object',
            'properties' => [
                'is_biodata' => ['type' => 'boolean'],
                'more_than_five' => ['type' => 'boolean'],
                'people' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => $person,
                        'required' => array_keys($person),
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['is_biodata', 'more_than_five', 'people'],
            'additionalProperties' => false,
        ];
    }
}
