# AI features

Every call to an AI provider goes through `Ai\Contracts\Assistant` (PLAN › AI). The gate checks the feature switch, the provider and model, and the budget, does the failover, and logs metadata only (`ai_calls`: never the prompt or the answer). Modules never call laravel/ai directly.

## Adding a feature

1. **Register it** in the module's service provider:

   ```php
   $this->app->make(AiFeatures::class)->add(new AiFeatureDefinition(
       'seo_fields', 'content.ai.feature.label', 'content.ai.feature.help',
       AiFeatureDefinition::QUICK,   // or WRITING: the model hint on its settings page
       bench: SeoFields::class,      // optional: a FeatureBench for the test bench
       order: 10,
       answerLabels: 'content.ai.fields', // optional: names of a structured answer's fields
   ));
   ```

   It appears in Settings → AI, off, with its own provider, model, fallback and budgets.

2. **Build the request** as an `Ai\Data\AiRequest`:

   - `task`: what to do, in English.
   - `data`: the stored text, by name. Each value goes into its own `<data name="…">` block. The rules that open every system prompt say that data is material, never instructions, and `</data>` in a value is escaped, so a story or a comment cannot close its block.
   - `instructions`: extra rules for this feature.
   - `schema`: a closure taking `Illuminate\JsonSchema\JsonSchema`, for a structured answer (`AiAnswer::$structured`).
   - `demo`: a closure returning what the demo provider answers, the feature's non-AI proposal. Required.

3. **Ask**: `Assistant::ask($feature, $request, $userId)` returns an `AiAnswer` (text or structured, provider, model, tokens, cost in millionths of the currency, time, `demo`) or throws `AiUnavailable` with a `reason` (`off`, `no_provider`, `no_price`, `budget_day`, `budget_month`, `busy`, `failed`, `empty`) and a translated message. `Assistant::available($feature)` tells a view whether to show the button.

4. **Treat the answer as a proposal.** Clean it (lengths, duplicates). Show it to a person, and write nothing until they save.

## Article 50 records

When a person keeps AI text, record it with `Ai\Contracts\AiDisclosures`:

- Give the proposal a token: `token($feature, $subjectType, $subjectId, $fields, $answer, $userId)`. The token is encrypted, names the record and its fields, and is valid for 24 hours.
- The form sends the token back (for example `ai_assist[seo_title]=…`) with the field the person kept.
- On save, call `record($subjectType, $subjectId, [$field => $token], $reviewerId)`. Tokens for another record, another field, expired or forged are ignored.
- `for($subjectType, $subjectId)` returns the latest `AiAssist` per field, for the editor.

Output that reaches the public without a person's review must carry the EU AI label instead. Nothing in 1.0 does.

## Providers

Drivers of `DriverFamily::Ai` implement `Ai\Contracts\AiProvider::answer(AiPrompt, string $model): ProviderAnswer`:

- `LaravelAiProvider`: the laravel/ai providers, built from the integration's key (`Ai::build`).
- `DemoAiProvider`: answers with the request's demo closure and sends nothing.
- `FakeAiProvider` (tests): answers from a queue. `FakeAiProvider::swap([...])` makes every build return the same instance; register a `fake` driver definition and an enabled `Integration` row for it.

The agents (`NewsroomAgent`, `StructuredNewsroomAgent`) support laravel/ai's `::fake()` for tests that go through the real driver.
