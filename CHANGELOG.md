# Changelog

All notable changes to Advanced Polls are documented here.

## 1.8.3 - 2026-12-30

- Preview and save topic edits after a poll has closed without reopening it or losing votes. Preserve the exact closing time of manually closed polls and allow edits to polls longer than 999 days.
- Keep poll settings and ballots intact when editing without poll permissions, replying, or editing a reply.
- Preserve quotation marks in additional question titles and respect an unchecked first-question requirement.
- Keep questionnaire ballots consistent when phpBB resets votes after a change in the number of options. Use the existing append mode to add options without resetting votes.
- Apply topic visibility, password-protected forum access and ACP voter settings consistently to multi-question polls.
- Balance image choices across rows in prosilver and align scores, result bars and voter lists on every question.
- Improve spacing around the duration controls, the warning about adding options and collapsed questionnaires.

## 1.8.2 - 2026-12-21

- Show moderator voter information for every question in a questionnaire, in ballot order, respecting topic visibility and forum access.
- Hide the abstention action once a ballot has been recorded or voting is unavailable, and restore the appropriate ballot controls after an allowed vote deletion.
- Keep questionnaire navigation close to the active question and show its numbered position in a localized pagination indicator.
- Display result labels in bold above compact, left-aligned preview images.

## 1.8.1 - 2026-12-21

- Present ranking limits and voting errors in the forum's styled modal.
- Keep additional question navigation together with the poll, before advertisements placed after the primary question.
- Render BBCode in additional question titles and options, including image BBCode in existing polls, respecting the saved first-post BBCode setting and the poll author's current forum permissions.
- Preserve the natural dimensions of poll images within the available space on desktop and mobile screens.
- Display selected ranks and styled result bars consistently on all questionnaire pages, including after voting has closed. Respect the configured result visibility on every page.

## 1.8.0 - 2026-12-21

- Allow additional questions to specify a lower selection limit, including shorter ranked ballots that use the first configured point values.
- Make completed-vote result visibility consistent across vote modes, scoring, rankings, multi-question ballots and the poll directory.
- Refresh result visibility when a voter changes a completed ballot.
- Keep primary and additional question controls independent when their option IDs coincide.
- Preserve the voter lists for every option in additional questions when the poll is reopened.
- Allow readers to navigate required questions after voting has finished or the poll has closed.
- Add browser regression coverage for these behaviours in the Docker lab.
- Clarify ACP configuration and poll-ended notification types.

## 1.7.9 - 2026-11-15

- Fixed the "Limit votes" option only hiding the voting form: a member who had not posted in the topic could still vote in a single-question poll by sending the vote request directly. The vote is now refused before phpBB stores it.
- Guests can no longer vote in a poll limited to members who posted in the topic, matching multi-question polls; before, one guest post made the poll open to every guest.
- The voting form and the vote itself now share a single check, run once per topic, so the `wolfsblvt.advancedpolls.modify_poll_limit` event applies to both.
- Added regression coverage for refused, accepted and guest votes.
- Fixed voting in multi-question polls, which failed with an SQL error since 1.4.0 because `forum_status` was read from the topics table. The vote response now also loads its confirmation message and shows the totals of the topic's own first question instead of matching option numbers from other polls.
- Translated the poll data cleanup page into every shipped language.
- Escaped output with phpBB's `utf8_htmlspecialchars()` and cast or escaped every dynamic value where SQL conditions are built, as the Extension Pre Validator expects.
- Declared the licence in `composer.json` as `GPL-2.0-only`, the current SPDX identifier for the same GPL version 2 licence.

## 1.7.8 - 2026-10-17

- Fixed posts and edits silently refusing to submit when the poll panel rendered "Options per user" as 0, which happened on every first post of a topic without a poll.
- Clamped the posting form's options-per-user and scoring values to at least 1 so legacy topic rows cannot leave an invalid number field inside the hidden poll tab.
- Aligned the extension's options-per-user field with phpBB's own minimum so an out-of-range value produces a visible board error instead of a dead submit button.
- Added regression coverage for the posting template values.

## 1.7.7 - 2026-08-23

- Fixed ACP cleanup confirmation forms posting to the board index when phpBB supplied an ACP-relative module action.
- Let phpBB select its canonical confirmation target so accepted cleanup requests remain inside the ACP.
- Added regression coverage for the confirmation form action.

## 1.7.6 - 2026-08-22

- Fixed confirmed ACP cleanup requests reading destructive action state from phpBB's aggregate request bag on affected server and proxy configurations.
- Read cleanup actions, selected topic IDs and batch totals explicitly from the POST body.
- Reject malformed confirmation submissions instead of silently returning to the unchanged cleanup report.
- Added regression coverage for missing confirmation state and explicit POST transport.

## 1.7.5 - 2026-08-21

- Processed board-wide residual poll cleanup in resumable batches of 100 topics with signed continuation links and visible progress.
- Removed duplicate ACP routing fields from confirmation forms so the canonical module URL remains authoritative.
- Avoided repeating the complete integrity summary before an accepted cleanup and restricted wrapper updates to explicit batch topic IDs.
- Added regression coverage for batch cursors, resumable progress and protection against unintended global updates.

## 1.7.4 - 2026-08-21

- Fixed ACP cleanup result rendering and restored the selected report after cancelling confirmation.
- Replaced the redundant normalization action with a dedicated cleanup for empty phpBB poll-title wrappers.
- Fixed confirmed cleanup requests preserving the ACP module route and executing without the original form token.
- Added explicit handling for invalid confirmations and end-to-end regression tests for the cleanup flow.

## 1.7.3 - 2026-08-19

- Treated phpBB's `<t></t>` rich-text wrapper as an empty poll title instead of a valid title.
- Added a confirmed ACP action that normalizes empty stored titles without modifying poll options, votes or timing data.
- Reported how many requested residual rows were cleaned and how many were skipped after safety revalidation.

## 1.7.2 - 2026-08-19

- Fixed the poll directory and status manager counting stale topic metadata as real polls.
- Required real poll options before a poll can be listed, opened or closed.
- Added an ACP integrity report with raw titles, timing fields, poll options and vote counts.
- Added selective and board-wide cleanup for residual poll metadata, protected by confirmation, CSRF validation and an administrator log entry.
- Added an ACP setting for the poll-directory tab order; the first configured tab is the default, while new installations retain All, Open, Closed.
- Kept ambiguous rows with poll options or vote history read-only for manual review.

## 1.7.1 - 2026-08-18

- Fixed the scheduled poll start column using phpBB's portable full timestamp type.
- Added a migration that widens columns already created by version 1.7.0 without losing data.

## 1.7.0 - 2026-08-18

- Added optional poll start scheduling with local date/time input.
- Kept scheduled polls hidden while their topics remain visible.
- Blocked normal, AJAX and multi-question voting before the scheduled start.
- Excluded future polls from the poll directory and bulk status actions.
- Based finite poll durations on the scheduled start.
- Added ACP configuration, migrations, prosilver support and translations for all bundled languages.

## 1.6.1 - 2026-08-18

- Consolidated the unreleased schema repair into the final 1.6.1 migration.
- Added permission-aware open/close management for individual or selected polls.
- Improved poll directory pagination, responsive toolbars, row status cues and theme consistency.
- Fixed encoded URL separators, escaped titles and poll result labels.

## 1.6.0 - 2026-08-06

- Added the searchable and filterable poll directory.
- Added total/average scoring summaries, score distributions and ranked result breakdowns.
- Added configurable result percentages and result ordering.
- Added Danish and completed the bundled language catalogues.

## 1.5.0 - 2026-08-04

- Added permission-controlled appending of options to existing polls.
- Added notifications when options are appended.
- Preserved existing votes and validated structural changes.

## 1.4.0 - 2026-08-03

- Added multi-question polls with required and optional questions.
- Added ranked and scoring vote support for additional questions.
- Added collapsible poll presentation.
- Added guest ballot tracking and supporting database tables.

## 1.3.0 - 2026-08-02

- Added explicit result visibility and vote mode policies.
- Added choice, scoring and ranking poll types.
- Added poll-end notifications, vote deletion and abstainer display.
- Retained names for votes belonging to deleted users.

## 1.2.4.3 - 2022-11-29

- Last release from the previous public branch baseline.
