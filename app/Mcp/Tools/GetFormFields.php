<?php

namespace App\Mcp\Tools;

use App\Services\ClaudeExtractor;
use App\Support\ProfileForm;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Lists the biodata fields to fill and the allowed values for dropdown fields such as religion, caste, education and district. Call this before add-biodata.')]
class GetFormFields extends Tool
{
    public function handle(Request $request, ProfileForm $form): Response
    {
        $lines = ['Fields (send each as a string, or null if not in the biodata):'];
        foreach (ClaudeExtractor::FIELDS as $name => $description) {
            $lines[] = "- $name: $description";
        }

        $lines[] = '';
        $lines[] = 'Allowed values for dropdown fields. Use the closest one if the biodata spells it differently; the app also matches spellings.';

        foreach ($form->options() as $type => $options) {
            if ($type === 'height') {
                continue; // height is sent as written and converted by the app
            }

            $byParent = collect($options)->groupBy('parent');
            foreach ($byParent as $parent => $items) {
                $title = $parent ? "$type (for $parent)" : $type;
                $lines[] = "- $title: " . $items->pluck('label')->implode(', ');
            }
        }

        return Response::text(implode("\n", $lines));
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
