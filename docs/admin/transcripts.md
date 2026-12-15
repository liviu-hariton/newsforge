# Interview transcripts

**Transcrieri** (Transcripts) turns an interview recording into text you can search, quote from and correct. It needs *Transcribe interview recordings*, which editors, copy editors, reporters and photographers have by default.

## Set up a provider

Transcription uses its own service under **Settings → Integrations › Transcription**: OpenAI, Google Gemini, Mistral, Groq, ElevenLabs or OpenRouter, each with the newsroom's own API key. Leave *Model* empty to use the provider's current transcription model, or name one. Until a service is on, the Transcripts page says so.

The **Demo** service transcribes nothing: whatever you upload, it returns the same short two-voice interview, for trying the page out.

## Transcribe a recording

1. Open **Transcrieri** and fill in *Transcribe a recording* on the right.
2. Give it a title for yourself (who and what). The title stays in Newsforge: only the audio goes to the provider.
3. Choose the recording: MP3, M4A, WAV, OGG, WebM, FLAC or an MP4 video, up to 25 MB (about an hour of compressed speech; providers refuse larger files).
4. Choose the language if you know it, or let the model tell.
5. Keep **Tell the voices apart** on to have each passage marked with its speaker (OpenAI, Gemini, Mistral and ElevenLabs can; Groq gives the text without speakers).

The transcription runs in the background; the page shows the transcript when it is ready. If the provider refuses or does not answer, the transcript says so and **Try again** sends the same recording once more.

## Work with a transcript

- The **passages** list what the model heard, each with its time. Click a time to play the recording from there.
- Give the speakers their names (*Speaker A* → *Ion Popescu*); the passages use them.
- Correct the **transcript** text as you listen and save. The passages keep what the model heard, so you can always compare.
- **Search** on the Transcripts page finds a word or phrase in titles and transcripts.

## Who sees what, and for how long

A transcript is its reporter's: nobody else sees it or hears its recording. People with *See and delete everyone's interview transcripts* (the editor-in-chief by default) see all of them, for when a reporter leaves.

The recording is a source's voice: it stays on the private disk, is never cached on the way to your browser, and is deleted 30 days after upload by the scheduled task *Delete old interview recordings*. The text stays until you delete the transcript. Neither the recording nor the text is written to the integration log.
