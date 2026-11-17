# Desks and workflow

A **desk** mirrors part of your newsroom: politics, local, sport, the photo desk. Each story belongs to one desk and moves through that desk's **workflow**, a list of stages you name yourself. Desks can require **sign-offs** before a story may be published.

## The workflow in the story editor

The **Publish** tab of every story shows its workflow:

- **The stages**, in order, with the current one highlighted.
- **The next step** as a button: *Move to Editing*, *Send to sign-off* and so on. You only see the moves you are allowed to make.
- **Send back**: returns the story to an earlier stage. Write why: the author sees the note in the history. Sending a story back withdraws its sign-offs, because they belonged to the version that was signed.
- **The desk**: hand the story to another desk. It keeps its kind of stage (a story in editing stays in editing) and the new desk gives its own sign-offs.
- **Sign-off · 1 of 3**: the checks the desk requires, who signed each and when. Nobody can sign off their own story. When the last check is signed, a story waiting for sign-off becomes *Ready*.
- **Internal notes**: for the newsroom only. They never appear on the site. Mark a note *Resolved* when it is dealt with.
- **Workflow history**: every move, sign-off, desk change and override, with who and when.

A new story starts on the first stage of your desk (or the first desk, if you belong to none).

## Publishing and sign-off

On a desk with **Publish only after every sign-off** switched on, a story can be published or scheduled only once it is *Ready*. Pressing *Publish now* earlier saves the story and explains what is missing.

Someone with the permission *Publish without the sign-offs the workflow asks for* (the editor-in-chief, by default) can publish anyway, for breaking news. The workflow history records that they did.

The default desk of a new install, *Redacția*, does not enforce sign-off, so a newsroom with a single editor can publish from day one. Switch it on when your desks are set up.

## Setting up desks

**Settings → Desks and workflows** (permission *Configure desks and workflows*):

- **Desks**: name (per edition), the workflow they use, whether sign-off is enforced, members, and which members are **desk editors**. Desk editors may move any story on their desk and give the sign-offs that name no role.
- **Required sign-offs**: for example *Approved by the desk editor*, *Legal check*, *Photo rights confirmed*. Choose which roles may give each one, or leave it empty for the desk editors.
- **Workflows**: the stages, in order. You name each stage and choose its type:
  - *Writing*: the reporter is writing.
  - *Editing*: an editor works on it (editing, copy desk, photo desk).
  - *Sign-off*: waiting for the desk's sign-offs.
  - *Ready to publish*: signed off.
  A workflow needs a *Ready to publish* stage and at least one stage before it. You can limit who may move a story into a stage (for example, only the copy chief into *Copy desk*). If you remove a stage, its stories move to the first remaining stage of the same type. Several desks can share one workflow.
