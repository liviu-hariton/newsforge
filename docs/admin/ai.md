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

## Editing aids

Four more features for the story editor, each switched on, routed and budgeted on its own in **Settings → AI**. When at least one is on, the editor's side panel has an **AI** tab with a section per aid. Each reads the last saved version of the story; nothing changes until you pick a proposal and save.

- **Headline variants**: five headlines, made different on purpose (plain, leading with the consequence, short for phones, for search, with the most striking fact). **Folosește** puts one in the headline; you can also take one to a [headline test](fronts.md).
- **Key points**: three to five short sentences with the story's main facts. **Folosește punctele** fills the *Key points* box under the standfirst, which you can edit like any text.
- **Tag suggestions**: the people, places, organisations and subjects the story is about, your existing tags first. A click adds a tag to the story's tags.
- **Copy-edit**: spelling, grammar, diacritics, consistency of names and numbers, and your rules from *How the newsroom writes*. It lists each passage struck through with the proposed change and the reason; you make the changes you agree with in the text. It never changes facts, names, numbers or quotes, and it changes nothing by itself.

**Alt text** works on an image's page in the media library: **Propune text alternativ** sends the picture and its caption to the provider and proposes alt text in each language edition. Names come only from the caption, never from the face. It needs a model that reads images (most current models from Anthropic, OpenAI, Google and Mistral do). Pictures over 4.5 MB go as their 1024-pixel web version.

Headlines, key points and alt text you keep are recorded like the search fields below; tags and copy-edit changes are your own work and are not.

## Translation

With the **Translation** feature on, the *Translations* box of a story's **Publish** tab has, next to *Create the EN version*, a **Translate into EN with AI** button. It starts the draft for that edition as usual, then sends the headline, subheadline, standfirst, key points and the text to your provider. Formatting, links, images, embeds, the category, the authors and the lead image stay as they are; only the words change.

A long story takes the model a minute or two, so the work runs in the background: the draft's page says it is translating and opens the editor by itself when the text is in. The draft then carries a notice: read it against the original (the notice links to it) before you publish. The first editor to save it is recorded as the reviewer of the translated fields (AI Act, Article 50). A passage the model did not return keeps the original text, and the notice says how many.

The translation never runs over a version someone started: it is offered only for editions the story does not have yet, and it stops if the draft is changed before the model begins. Stories over about 10,000 words are refused; translate them by hand.

### Glossary

**Settings → AI › Glossary** keeps your terms consistent: one entry a line, the term in one language, `=`, the term in the other (`Consiliul Județean Tulcea = Tulcea County Council`). A term alone on its line is never translated: a person's or a brand's name. Lines starting with `#` are notes. Each translation sends only the entries its story uses.

## AI Act, Article 50

When you save a story with a field filled from a proposal, Newsforge records which field, the feature, the provider and model, **who saved it** and when. The SEO tab lists these records (*Written with AI*), and they stay with the story.

Text that a person has reviewed and kept, as here, does not need a public AI label under Article 50 of the AI Act: the newsroom holds editorial responsibility for it. Newsforge 1.0 has no AI output that reaches readers without a person's review. Images marked as AI-generated in the media library are labelled wherever they appear (see [Media library](media.md)).
