# Advanced Polls

[![Latest release](https://img.shields.io/github/v/release/Leinad4Mind/advancedpolls?display_name=tag&sort=semver)](https://github.com/Leinad4Mind/advancedpolls/releases)
[![Tests](https://github.com/Leinad4Mind/advancedpolls/actions/workflows/tests.yml/badge.svg)](https://github.com/Leinad4Mind/advancedpolls/actions/workflows/tests.yml)
[![License](https://img.shields.io/badge/license-GPL--2.0-blue.svg)](license.txt)

Advanced Polls extends phpBB's poll system with scheduled starts, configurable visibility and vote-change rules, scoring and ranking polls, multi-question ballots, voter information, notifications, and more.

## Requirements

- phpBB 3.3.0 or later (phpBB 4 is not supported)
- PHP 7.1.3 or later
- The prosilver style

## Features

### Poll types and questions

- Standard choice polls.
- Numeric scoring polls with a configurable minimum and maximum score.
- Scoring results can show accumulated points or the arithmetic average per option.
- Ordered ranking polls: users select options in preference order and the configured decreasing point values are assigned automatically.
- Multi-question polls presented as pages within one ballot. Questions share the poll type, points, visibility, and vote-change rules. Each additional question can use a lower selection limit and inherits the first ranking point values.
- Each question can be required or optional, allowing users to continue without answering optional pages.

### Voting and visibility

- Four result visibility modes: always public, after the first vote, after all available votes are used, or only after the poll ends.
- Three vote-change modes: no changes, incremental voting, or unrestricted changes while the poll is open.
- Optional deletion of a user's own vote when vote changes are allowed.
- Multiple votes or points may be assigned to an option, with per-option and total limits.
- Voting may be restricted to users who have already posted in the topic.
- Voting can be allowed in locked topics while the poll itself remains open.
- Users may explicitly abstain and view results; the abstainer count and permitted names can be displayed.
- Registered and guest voting are supported by the applicable phpBB permissions.

### Results and management

- Voters can be shown per option, controlled by forum and moderator permissions.
- Detailed scoring and ranking breakdowns are available without reloading the topic.
- Numeric scoring bars can display averages and optionally hide percentage labels.
- Results may be sorted by their result value.
- A board-wide poll directory lists accessible open and closed polls, with configurable tab order and an optional navigation-bar link.
- Administrators can inspect and safely clean residual poll metadata through an ACP integrity report.
- Polls can be prepared with a future start date and time. Their topics remain visible while the poll itself stays hidden and inactive until the scheduled start.
- Polls can end after a duration in days or hours, or at an exact date and time.
- Users can collapse individual polls when the feature is enabled in the ACP. It defaults to enabled on a new installation when `phpbb/collapsiblecategories` is installed, but administrators can always override it.
- Poll voting, multi-question navigation, and voter information use AJAX where supported by the page action.

### Safe poll updates and notifications

- New options can be appended to an active poll without resetting existing votes.
- Safe append mode requires vote changes to be allowed and does not permit existing questions or options to be renamed, removed, or reordered.
- Previous registered voters can be notified when new options are added, subject to the ACP setting and their notification preferences.
- Eligible voters of hidden polls can be notified when the poll ends and its results become visible.
- Option additions are recorded in a revision log.
- Votes belonging to deleted accounts follow the selected phpBB deletion operation: retaining posts preserves the vote under the retained username, while deleting posts removes the vote.

## Changes by release

### 1.8.3

- Preview and save topic edits after a poll has closed without reopening it or losing votes. Preserve the exact closing time of manually closed polls and allow edits to polls longer than 999 days.
- Keep poll settings and ballots intact when editing without poll permissions, replying, or editing a reply.
- Preserve quotation marks in additional question titles and respect an unchecked first-question requirement.
- Keep questionnaire ballots consistent when phpBB resets votes after a change in the number of options. Use the existing append mode to add options without resetting votes.
- Apply topic visibility, password-protected forum access and ACP voter settings consistently to multi-question polls.
- Balance image choices across rows in prosilver and align scores, result bars and voter lists on every question.
- Improve spacing around the duration controls, the warning about adding options and collapsed questionnaires.

### 1.8.2

- Show moderator voter information for every question in a questionnaire, in ballot order, respecting topic visibility and forum access.
- Hide the abstention action once a ballot has been recorded or voting is unavailable, and restore the appropriate ballot controls after an allowed vote deletion.
- Keep questionnaire navigation close to the active question and show its numbered position in a localized pagination indicator.
- Display result labels in bold above compact, left-aligned preview images.

### 1.8.1

- Present ranking limits and voting errors in the forum's styled modal.
- Keep additional question navigation together with the poll, before advertisements placed after the primary question.
- Render BBCode in additional question titles and options, including image BBCode in existing polls, respecting the saved first-post BBCode setting and the poll author's current forum permissions.
- Preserve the natural dimensions of poll images within the available space on desktop and mobile screens.
- Display selected ranks and styled result bars consistently on all questionnaire pages, including after voting has closed. Respect the configured result visibility on every page.

### 1.8.0

- Allow additional questions to specify a lower selection limit, including shorter ranked ballots that use the first configured point values.
- Make completed-vote result visibility consistent across vote modes, scoring, rankings, multi-question ballots and the poll directory.
- Refresh result visibility when a voter changes a completed ballot.
- Keep primary and additional question controls independent when their option IDs coincide.
- Preserve the voter lists for every option in additional questions when the poll is reopened.
- Allow readers to navigate required questions after voting has finished or the poll has closed.
- Add browser regression coverage for these behaviours in the Docker lab.
- Clarify ACP configuration and poll-ended notification types.

### 1.7.9

- Enforces the "Limit votes" option when the vote is submitted, not only on the voting form, so a member who has not posted in the topic can no longer vote by sending the request directly.
- Refuses guests in polls limited to members who posted in the topic, as multi-question polls already did.
- Fixes voting in multi-question polls, which failed with an SQL error since 1.4.0, and returns the confirmation message and the first question's own totals after each vote.
- Translates the poll data cleanup page into every bundled language.
- Escapes output with phpBB's `utf8_htmlspecialchars()` and casts or escapes every dynamic value in SQL conditions, as the Extension Pre Validator expects.
- Declares the licence as `GPL-2.0-only`, the current SPDX identifier for the same licence.

### 1.7.8

- Keeps posts and edits submittable when the poll panel renders "Options per user" as 0, which happened on every first post of a topic without a poll.
- Clamps the posting form's options-per-user and scoring values to at least one so legacy topic rows cannot leave an invalid number field inside the hidden poll tab.
- Aligns the options-per-user field with phpBB's own minimum so an out-of-range value reports a board error instead of blocking the form silently.
- Adds regression coverage for the posting template values.

### 1.7.7

- Keeps cleanup confirmation forms inside the ACP when phpBB supplies an ACP-relative module action.
- Lets phpBB select its canonical confirmation target so accepted cleanup requests no longer post to the board index.
- Adds regression coverage for the confirmation form action.

### 1.7.6

- Reads confirmed cleanup actions, selected topic IDs and batch totals explicitly from POST.
- Rejects malformed confirmation submissions instead of silently returning to an unchanged report.
- Adds regression coverage for server and proxy configurations where phpBB's aggregate request bag loses confirmation state.

### 1.7.5

- Processes board-wide cleanup in resumable batches of 100 topics with automatic progress.
- Uses signed continuation links and preserves the canonical ACP module route.
- Restricts every wrapper update to explicit batch topic IDs and avoids repeating the full integrity report after confirmation.
- Adds regression coverage for batch cursors, interrupted cleanup and empty batches.

### 1.7.4

- Fixed the complete ACP cleanup confirmation round trip, including module routing and native phpBB confirmation validation.
- Fixed cleanup result rendering and cancellation returning to the correct integrity report.
- Added a dedicated action for clearing empty phpBB poll-title wrappers while preserving all other poll fields.
- Added regression tests for initial, accepted, and rejected cleanup confirmations.

### 1.7.3

- Treated phpBB's `<t></t>` rich-text wrapper as an empty poll title instead of a valid title.
- Added a confirmed ACP action that normalizes empty stored titles without modifying options, votes, or timing data.
- Reported how many requested residual rows were cleaned and how many were skipped after safety revalidation.

### 1.7.2

- Fixed stale topic metadata being counted and managed as real polls.
- Required real poll options before a poll can be listed, opened, or closed.
- Added an ACP report showing raw poll fields, options, vote counts, and integrity status.
- Added confirmed, CSRF-protected cleanup for residual rows with no options or vote history.
- Kept ambiguous rows read-only for manual review and logged every cleanup action.
- Added an ACP setting for the poll-directory tab order; the first configured tab is the default, while new installations retain All, Open, Closed.

### 1.7.1

- Fixed scheduled start storage for Unix timestamps on MySQL.
- Added a safe migration for installations that already enabled version 1.7.0.

### 1.7.0

- Added optional scheduled poll starts using the poll author's local date and time.
- Kept scheduled polls hidden while their topics remain visible.
- Blocked normal, AJAX and multi-question voting before the scheduled start.
- Excluded future polls from the poll directory and bulk status actions.
- Based finite poll durations on the scheduled start.
- Added and validated the scheduled poll controls for prosilver.

### 1.6.1

- Added permission-aware open/close management for individual or selected polls.
- Improved poll directory pagination, toolbars, status cues and theme consistency.
- Fixed encoded URL separators, escaped titles and poll result labels.
- Consolidated the final schema migration for unreleased poll-management changes.

### 1.6.0

- Added accumulated-points and average-rating result modes for numeric scoring polls.
- Added detailed score/rank distributions and AJAX result details.
- Added the accessible poll directory and optional navigation-bar link.
- Added the option to hide percentage labels on scoring results.

### 1.5.0

- Added safe appending of options without resetting existing votes.
- Added fairness warnings, revision tracking, and notifications for previous voters.

### 1.4.0

- Added multi-question, paginated polls with required or optional questions.
- Added ordered ranking polls with automatic points based on selection order.
- Added globally shared scoring/ranking rules across question pages.
- Added independently configurable collapsible polls.
- Added and refined the prosilver templates and styling.

### 1.3.0

- Reworked result visibility and vote-change settings into explicit modes.
- Restored reliable notifications when hidden polls end.
- Added vote deletion and abstainer information controls.
- Added safe handling of votes after phpBB user deletion.
- Added a phpBB compatibility check, PHP 8 compatibility work, broader automated tests, and completed language catalogues.

## Installation

1. Download the installable `advancedpolls-<version>.zip` asset from the [latest GitHub release](https://github.com/Leinad4Mind/advancedpolls/releases/latest). Do not use GitHub's automatically generated **Source code** archives.
2. Extract the package into the `ext/` directory of your phpBB installation. The resulting path must be:

   ```text
   ext/wolfsblvt/advancedpolls/
   ```

3. In the ACP, open **Customise > Manage extensions** and enable **Advanced Polls**.

The release ZIP already contains the required `wolfsblvt/advancedpolls` directory structure.

## Configuration after installation

1. Open the Advanced Polls settings in the ACP and enable the board-wide features you want to offer. Review the defaults applied when users create polls.
2. Review the **Can see poll voters** forum permission and the corresponding moderator permission. Grant access only to roles or groups that may see voter identities.
3. If required, enable collapsible polls and the poll-directory navigation link in the extension settings.

The poll-directory tabs are initially ordered **All, Open, Closed**. Their order can be changed in the extension settings; the first configured tab becomes the default view used by the navigation-bar link. Explicit tab links, pagination, and poll-management redirects preserve the selected filter.

No additional setup is required for the remaining features.

## Updating

1. Disable Advanced Polls in **ACP > Customise > Manage extensions**. Do not delete its data.
2. Replace the files in `ext/wolfsblvt/advancedpolls/` with those from the new release package.
3. Enable the extension again so phpBB can apply the new migrations.
4. Purge the phpBB cache and review the extension settings and permissions.

Always use this disable/replace/enable sequence. Version 1.8.3 adds no database migrations. After upgrading, purge the phpBB cache and refresh any cached JavaScript and CSS. Version 1.8.2 improves questionnaire information, abstention controls and result previews, without adding migrations. Version 1.8.1 improves the presentation of ranking ballots and enables BBCode in existing extra questions, respecting the original post setting and current author permissions. Version 1.8.0 adds optional per-question selection limits. The migration keeps existing questions on the main poll limit and preserves their votes. phpBB must run all pending migrations before using the features.

## Poll data cleanup

Open **ACP > Extensions > Advanced Polls > Poll data cleanup** to inspect every topic carrying poll metadata, options, or vote rows. The report separates valid polls, safe residual titles, and ambiguous rows requiring manual review.

Only rows with a residual title and no poll options or vote history can be selected. You may clean selected rows or all safe residual rows. Both actions:

- require ACP board-administrator permission, a valid form token, and explicit confirmation;
- recheck the database condition immediately before the update;
- process board-wide operations in resumable batches of 100 topics;
- create an administrator log entry.

Create a complete database backup before cleanup. Rows with options or vote history are deliberately read-only so their evidence can be investigated manually.


phpBB can store an empty rich-text poll title as `<t></t>`. The report counts these wrappers separately and offers a confirmed normalization action which changes only `poll_title` to an empty database value. Existing options, votes, and timing fields are preserved for manual review.
## Languages

The repository includes Danish, German, German (formal), English, Spanish, French, Hebrew, Italian, Japanese, Dutch, Polish, Portuguese, Brazilian Portuguese, Pre-AO Portuguese, Russian, and Swedish language packs.

## Authors

- [Leinad4Mind](https://github.com/Leinad4Mind) — current developer
- José Alfonso Solera (jasolo) — previous developer
- Javier López (javiexin) — previous developer
- Clemens Husung (Wolfsblvt) — original developer

## License

Advanced Polls is released under the [GNU General Public License v2](license.txt).
