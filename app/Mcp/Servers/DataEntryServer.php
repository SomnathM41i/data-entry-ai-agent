<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\AddBiodata;
use App\Mcp\Tools\GetFormFields;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

/**
 * Lets an admin's own Claude chat read a biodata and send the details
 * here as drafts. Nothing is saved as a profile until the admin reviews it.
 */
#[Name('Data Entry AI Agent')]
#[Version('1.0.0')]
#[Instructions(<<<'TXT'
    This connector adds matrimonial biodatas to the Data Entry AI Agent as drafts for review.

    When the user shares a biodata (PDF, photo, Word or pasted text) and asks to add it:
    1. Call get-form-fields once per conversation to see the fields and allowed values.
    2. Read the biodata and call add-biodata with one entry in "people" per bride or groom (1 to 5).
       - Write every value in English; transliterate Marathi/Hindi names (राहुल -> Rahul).
       - Use null for anything not in the biodata. Never guess.
       - Never mix details from different people.
    3. Show the user the review links from the result. The drafts are not saved until reviewed in the app.
    TXT)]
class DataEntryServer extends Server
{
    protected array $tools = [
        GetFormFields::class,
        AddBiodata::class,
    ];
}
