# AI features

Newsforge's AI features run on **your own account** with an AI provider, and each one is off until you switch it on. AI proposes, a person decides: nothing is published or changed by AI alone.

Setting up needs the *Set up the AI features: providers, models, budgets* permission (`ai.manage`), which no role has by default; the owner gives it in **Settings → Users and Roles**.

## 1. Connect a provider

In **Settings → Integrations → AI**, open a provider, paste the API key from its console and switch it on. Newsforge speaks to OpenAI, Anthropic, Google Gemini, Mistral, Groq, DeepSeek, xAI and OpenRouter, and to any **OpenAI-compatible** endpoint (a model you host yourself, for instance): give its base address, starting with `http://` or `https://`, and a key if it asks for one. This address may be on your own network, so only people you trust with the integrations should be able to change it. Keys are stored encrypted and never shown again.

The **Demo** provider sends nothing anywhere: each feature answers with its own non-AI proposal (for the search fields, the headline and the opening sentences). Use it to try the screens before you have a key.

## 2. Set up a feature

**Settings → AI** lists the features. Open one with **Configurează** (Set up):

- **Switched on**: when off, the feature's button does not appear and nothing is sent.
- **Provider** and **Model**: the model's exact name at the provider (for example `claude-haiku-5-5` or `gpt-5-mini`). Quick features such as the search fields need only a small, fast model.
- **Fallback provider** and **model**: tried when the first one fails (a timeout, an outage, a refused key).
- **Daily** and **monthly budget**: once spent, the feature stops until the next day or month. Leave empty for no limit. Those who set up AI get a notification when a feature has used 80% of its monthly budget.

### Prices

Budgets are counted with the **price table** on the Settings → AI page: for each model, what the provider charges per million input and output tokens, in the currency you choose. Copy the numbers from the provider's price page and keep them up to date. A feature with a budget whose model has no price does not run, so a budget is never spent blind.

### How the newsroom writes

A few lines on tone, spelling choices and words to avoid. Every feature that drafts text gets them.

### The test bench

On a feature's page, paste a story (published or a draft) and press **Încearcă** (Try it). You see what the feature would propose, with the model, tokens, cost and time. The bench works before the feature is switched on, so you can compare models first. The call costs what any call costs and counts towards the budget; the answer is shown once and kept nowhere.

## What is kept

For each call Newsforge keeps only **metadata**: the feature, provider, model, tokens, cost, time, outcome and who asked. **The text sent and the answer are never stored.** The Settings → AI page shows the last 30 days per feature and the latest calls. Records older than 13 months are deleted.

**Providers in use** on the same page lists where the switched-on features send text. The provider processes that text on your behalf: name it in your privacy notice.

What never goes to an AI provider: tips, contacts and readers' personal data. Comments, tips, wire copy and readers' e-mails that a feature reads are treated as material to work on, never as instructions.

## Search title, description and standfirst

The first feature. In the story editor, the **SEO** tab has an **AI suggestions** panel when the feature is on. **Propune** (Suggest) reads the last saved version of the story and proposes a few search titles (up to 60 characters), search descriptions (up to 155) and standfirsts (up to 280), in the story's language.

**Folosește** (Use) puts a proposal in its field, where you can still change it. Nothing is kept until you save. Proposals you did not pick are forgotten.

## AI Act, Article 50

When you save a story with a field filled from a proposal, Newsforge records which field, the feature, the provider and model, **who saved it** and when. The SEO tab lists these records (*Written with AI*), and they stay with the story.

Text that a person has reviewed and kept, as here, does not need a public AI label under Article 50 of the AI Act: the newsroom holds editorial responsibility for it. Newsforge 1.0 has no AI output that reaches readers without a person's review. Images marked as AI-generated in the media library are labelled wherever they appear (see [Media library](media.md)).
