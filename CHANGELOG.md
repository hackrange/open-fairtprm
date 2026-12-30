# Changelog

All notable changes to the Fair TPRM & GRC Platform will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/), and this
project adheres to [Semantic Versioning](https://semver.org/).

## [3.1.0] - 2026-12-20 - Current

> **Current release.** `3.1.0` starts from the final `3.0.1` code and moves the
> image to Ubuntu 26.04 LTS. It ships to the `v3.1.0` image tag and to both the
> `master` and `3.1.0` branches. `3.0.1` now receives security fixes only, on
> its own branch.

### Upgrade notes
- **Downloads come from GitHub.** The one-command setup, the clone commands and
  the installer now use `github.com/hackrange/open-fairtprm`. Running the
  installer again moves an earlier install to that address. An install that you
  update by hand is moved with `git remote set-url` (see the README).
- **Back up before you upgrade.** The first start on the 3.1.0 image upgrades
  the database folder for MariaDB 11.8, once and automatically. This cannot be
  reversed: an older image (3.0.1 or earlier) can no longer open that folder.
  Create a backup under Admin > Database Backup and download it first. That
  backup restores on the previous image if you need to go back (start the
  previous image on an empty database volume and restore it there). A backup
  made on 3.1.0 restores on the previous image as well.
- **Use the host upgrade.** The Upgrade button on the Version page replaces the
  application files only. It does not move a container to the new operating
  system or database server. To move, pull the new image on the host and
  recreate the container; Admin > Version shows the steps. A container that
  was upgraded with the button keeps working on its old operating system and
  database server, and the Version page says so.
- **Sign-in limits are now enforced.** The session timeout, login attempts and
  lockout time under Admin > General were saved but never applied. Values that
  are still an old shipped default are set once to what was really in force (1
  hour, 5 attempts, 30 minutes). Any other saved value now takes effect and
  overrides `config.php`, so check that page after the upgrade.
- **One FAIR analysis for each vendor.** Vendors that already have several keep
  them until an administrator chooses the one to keep on the FAIR dashboard.
  The upgrade itself deletes none.
- **Old FAIR drafts are deleted.** Drafts that were never completed and not
  changed for 5 days are deleted by a daily job, starting the first night after
  the upgrade.
- **New emails.** Owners of GRC policies are reminded of a review that is due
  within 30 days, at most once a week. The job can be switched off under Admin
  > Scheduler.
- **Certificate reminders are off until you switch them on.** An earlier 3.1.0
  build saved the job Certificate Expiry Reminders as on; the update switches
  it off once. Switch it on and choose who gets the email under Admin >
  Scheduler.
- **Scanner blocking follows its setting.** An installation whose setting said
  off still had it on after every restart. It is now really off there: check
  Admin > Lockdown if you want it on.
- **GRC contributors answer only questions assigned to them.** Assign the tasks
  before you upgrade if contributors answered other questions until now.
- **Older FAIR results held at $1,000.** A result that was capped although the
  vendor holds records says so on its page. Open the analysis and submit it
  again for the current figure.
- **New FAIR figures of insured vendors are lower.** Saved results stay as they
  are. The FAIR dashboard lists the ones to submit again, with the reason; if a
  result was used for a contract or an approval, look at it first.
- **FAIR analyses need all three record counts.** Submitting one, on the form
  or by import, asks for the number of PII, SPII and SOX records; enter 0 when
  the vendor holds none. Drafts may leave them empty. An import file needs all
  three columns filled. In the API an unanswered count is now empty, not 0.
- **The AI no longer sets FAIR figures.** Analyses that were saved with an AI
  estimate keep their figure and are listed on the FAIR dashboard. Submit them
  again for the calculated one; it is usually lower.
- **Some vendors lose their scanner grade.** A grade now needs at least 80% of the
  outside checks, by their weights. A vendor with less shows "Not enough
  evidence" instead, usually because only its email settings could be seen, and
  counts as not scored. The update applies this to stored results. A vendor with
  an open critical vulnerability is no longer green. Shadow SaaS apps keep the
  score of their last scan until they are scanned again. For a vendor with
  several domains the main domain has to reach the 80%; this takes effect with
  the next scan.
- **Confirm your vendors' ISO 27001 certificates.** One that nobody confirmed no
  longer lowers a new FAIR figure, so new figures of these vendors are higher
  until Cyber TPRM or an administrator confirms it on the vendor's Documents
  tab. The ISO 27001 box on the form and in an import file counts only with a
  confirmed certificate, unless one of these two roles sets it. Saved results
  stay as they are.
- **Expired ISO 27001 certificates no longer lower a FAIR figure.** Saved
  results stay as they are. Open and submit an analysis again and the yearly
  loss of a vendor with an expired certificate is higher.
- **Changing the rating source removes the current scores.** Each source has
  its own scale. Vendors are scored again by the new source; past scores stay
  in the history.
- **Legal can perform FAIR analyses.** The Legal group gets the permission to
  create them with this update.

### Added
- **New: Fourth parties seen in public DNS.** Subprocessors has a new tab, Seen
  in DNS. It lists outside services your vendors use, such as mail, help desk
  and single sign-on, judging by their public DNS records. It knows about 150
  services and shows the records behind each finding and how sure it is. Add
  findings to the subprocessors, one or many at once, or dismiss them. The list
  can be filtered and exported, and a vendor's own Subprocessors tab shows what
  is not decided yet. A finding is a hint and changes no score.
- **New: Scheduled job Fourth Party Discovery.** It checks each vendor once a
  week and sends only DNS questions; vendors are not contacted. It is off until
  you switch it on under Admin > Scheduler.
- **New: Fourth parties in the Cyber To-Do list.** One item covers what the
  first round found at Tier 1 vendors. Later, a Tier 1 vendor gets an item when
  a new service shows up. Items can be assigned, snoozed and closed.
- **Improved: No second entry for the same subprocessor.** Adding one by hand,
  from a CSV file or from DNS now finds the company that is already on record by
  its domain, or by its name in another legal form ("Acme, Inc." and "Acme").
  Two people adding at the same moment no longer create it twice.
- **New: Questions about automated penetration tests.** The ISO 27001:2022 and
  Tier 2 vendor assessments ask five more questions: which automated platform
  the vendor uses for penetration tests or attack simulations, how often it
  runs and what it covers, how soon a flaw that attackers are using is tested
  for, whether fixes are tested again, and whether a summary can be shared.
  They are optional; to make one required, edit it under Admin > Template
  Builder. Questions you change or remove stay that way after an update.
- **Older assessments keep their questions.** The new questions are asked only
  in assessments created after the update. One that was already sent, started
  or completed does not show them, in the form, the reports, the downloads or
  the progress figure.
- **Updated: PHPMailer 7.5.3 and current Ubuntu packages** (sqlite security
  update).
- **New: Reminder before a contract is sent for signature (CLM).** The
  Signatures card says when insurance the contract requires is missing, too low
  or expired, and when the text still has made-up addresses such as
  name@company.example. Sending stays possible. The final review lists made-up
  addresses as well, as placeholders left in the text.
- **Fixed: Two people changing a contract at the same moment (CLM).** When two
  people added clauses, comments or edits at the same moment, the newer version
  could leave out the other person's change although it was shown as added.
  Now the second person is told that a newer version exists and nothing is
  saved over it. This covers drafted clauses, protections, replaced clauses,
  shared comments, answers to the other party's changes, restored versions,
  the browser editor and clean copies. A clause counts as added only together
  with the version that has it. A version that arrives while a contract is
  being locked for signature stops the lock, and a copy brought back from
  SharePoint by two clicks is added once.
- **Fixed: "We agree" on the secure link (CLM).** Agreeing twice is recorded
  once. A link that was withdrawn a moment before takes no agreement, message
  or version any more. The activity log names the fingerprint of the file they
  agreed to and of the copy they last downloaded.
- **Improved: Clean copies for signature (CLM).** A clean copy is compared with
  the version it was made from, tables, headers and notes included, and is not
  locked when a word differs. The message shows the first difference.
- **Fixed: a clean copy that lost a space passed the comparison (CLM).** "Now
  here" and "nowhere" counted as the same wording, because words were compared
  without the spaces between them. They are now compared word by word. Wider
  spaces and other paragraph breaks still do not count as a difference.
- **Fixed: script errors from sidebar icons.** Leaving a page before its menu
  icons were loaded wrote errors to the browser console. The menu was never
  affected.
- **New: Search contracts by term (CLM).** Legal > Search by term finds signed
  contracts by what they say: who has to tell us about a security incident
  within 48 hours, which liability caps are below an amount, which contracts
  name a governing law. Choose a term, a condition and who must do it. Each
  contract is answered with the term that governs it today, as on the contract
  page: an order follows its master agreement, and an amendment replaces what
  it amends. The answer comes in three lists, so that a gap is never read as a
  "no": matches; contracts to check by hand (statements that disagree, a
  restricted agreement, another currency, nobody named as responsible); and
  contracts with no confirmed term. Every row quotes its passage, and each list
  can be exported. Only terms that Legal has confirmed are searched, and only
  contracts the user may open.
- **Fixed: Dark mode on contract pages.** Search by term, Obligations, Service
  credits, Templates and clauses, NDAs, employee NDAs, My CLM Tasks and the
  pages behind them, and the "Access denied" page, kept white cards with pale
  text in dark mode.
- **Fixed: Unconfirmed terms of a restricted agreement.** The Effective terms
  card told readers outside Legal and Procurement that an unconfirmed term was
  on record when it came from a restricted agreement above the contract. It now
  says nothing, as it already did for confirmed terms.
- **Contracts: self-service NDAs for other companies.** Procurement, Cyber TPRM
  and Legal invite a company to a mutual NDA before it is a vendor. The contact
  confirms an emailed code, enters the company's name and address, reads the
  agreement and accepts it. A text that is accepted unchanged goes straight to
  signing, because Legal approved it in advance: one person adds a template,
  another publishes it. A change, a question, another signer or a detail that
  does not look like a name or address goes to Legal first. Withdrawing a
  template ends its open invitations and signature requests. A recommended starting text is included as a draft; have your counsel
  review it. Off until switched on under Admin > Features.
- **Contracts: a reusable link to ask for an NDA.** Legal creates one link for a
  website or an email signature. A company leaves its details and confirms an
  emailed code; a person here checks the request before an invitation goes out.
  The page shows no agreement and no names, and requests are limited for each
  mailbox, network address and day. Off by default (Admin > Features, "Reusable
  NDA link").
- **Obligations after signature.** A signed contract now records what has to be
  done, by whom and by when: on one date, again and again, or within a time
  after an event such as an incident. Legal adds obligations by hand or lets
  the AI propose them from the newest version, each with its passage; nothing
  counts until Legal confirms it. Owners report their work under My CLM Tasks
  with proof, and somebody else in Legal checks it. Business days leave out the
  company holidays set by an administrator, an amendment changes the due time
  of open work, and an hourly job sends each reminder once. The new page Legal
  > Obligations lists everything with a CSV export, the API adds
  `GET /contracts/{id}/obligations`, and the vendor page names overdue vendor
  obligations as a fact that changes no score.
- **Contracts: two people at the same moment.** When the last two approvers
  decided at the same moment, both answers were saved but the approval stayed
  open. It now closes. An approval is no longer recorded for a version that
  was rejected, withdrawn or replaced a moment before. Simultaneous changes of
  one contract no longer make its activity log look broken, and no longer end
  in an error for one of the two people. If an old approval is still open
  although everybody answered, Legal withdraws it and asks again.
- **Templates and approved clauses.** The new page Legal > Templates and
  clauses holds the texts Legal has approved. One person in Legal adds a Word
  template or a clause as a draft, a second person reads and publishes it. A
  published text never changes; a new revision replaces it, and Legal sees which
  contracts used which revision. A contract without a version can start from a
  template: names, dates and value come from the contract record, other fields
  are asked for, and the finished text is shown before it becomes version 1. An
  approved clause goes into the newest Word version word for word, as a tracked
  change. Every contract still goes through the normal approvals.
- **Contracts: locked while a file is being checked.** When a contract was
  locked for signature or closed while a new version was still being scanned,
  that version was added all the same. The lock is now checked again right
  before the version is saved. The approved version was never replaced.
- **NDA templates: text from the document properties.** A template with a text
  that Word takes from the document properties is refused with an explanation:
  Word could show that text instead of the one that was filled in.
- **Service credits for downtime.** A signed contract now records the uptime it
  promises: target per month, credit steps, the fee, limits per month and per
  contract year, and the days to claim. The owner of a service records downtime
  by hand or from a CSV file and closes each month; only then the credit is
  worked out. A month without a complete record counts as not measured, never as
  100 percent. Legal and Procurement record the claim, what was received and
  corrections; a reference counts once, and nobody can book more than is owed.
  An owner without access to the contract is shown no amount. New terms apply
  from a later month, closed months keep theirs. My CLM Tasks and an hourly job
  remind of months to close, credits to claim and misses that repeat. The new
  page Legal > Service credits lists what is owed, claimed and received in each
  currency with a CSV export, and the API adds
  `GET /contracts/{id}/service-credits`. No score or risk figure changes.
- **Obligations: two people at the same moment.** When two people changed the
  obligations of one contract at the same moment, the second one could work on
  the state from before. It now always sees what the first one saved. An owner
  who has become an auditor no longer keeps the work: the backup or Legal is
  told. The CSV export holds every row, also above 5,000.
- **Employee NDAs.** HR asks an employee to read and sign a confidentiality
  agreement on a private page: emailed code or the company's single sign-on,
  their own details and state, the agreement, questions, comments and, when
  allowed, proposed wording in the browser with every change tracked. Signing
  waits until Employment Legal has answered. Two new groups, HR and Employment
  Legal, are the only ones who see these agreements; nobody gets them
  automatically, not even administrators, who have a logged emergency access
  with a written reason. A recommended text without a noncompete is included
  as a draft: have your employment counsel review it for every state you use.
  The agreements are encrypted and kept apart from contracts, search, reports
  and the API. Off by default (Admin > Features).
- **Single sign-on: an empty email attribute no longer blocks sign-in.** When
  the identity provider sent a mapped email attribute without a value, the
  sign-in was refused. The name ID is used instead. Job title and department
  are filled in when the provider sends them, and left alone when it does not.
- **Contracts: the other party can edit in the browser.** A secure link can now
  offer an editor on the page, so nobody needs a Word license to answer. The
  sender chooses: suggest changes and comment, comment only, or Word only; it
  can be changed on the card while the link is open. Existing links stay Word
  only. Every change is tracked and carries the recipient's name; the server
  refuses anything else, and accepting or rejecting changes. Internal comments
  are never in the copy. Drafts are encrypted and private until sent, and are
  deleted once sent or after the link stops working. PDF files and documents
  the editor cannot keep exactly stay with Word.
- **Contracts: see what is shared before it is shared.** Sharing an internal
  comment first shows its exact text and the people whose open link will show
  it. If the comment changed meanwhile, nothing is shared.
- **Contracts: access for an approval ends with it.** Someone asked by name to
  approve a contract loses access to it when their task closes: they decide,
  the request is rejected or withdrawn, or a newer version is added. Legal can
  keep them on the contract, when asking or later on the Access card. Access
  given that way by an earlier 3.1.0 build is ended by the daily job once the
  approval is over.
- **Contracts: comments are private until shared.** In a file from the other
  party every comment now starts internal, also those by people who are not
  users here. One button shares all comments of one person. **Check open
  negotiations after the upgrade:** the other party's own comments are left out
  of the next copy until Legal shares them.
- **Contracts: two more emails.** The legal owner (or the legal group) hears
  when procurement sends a contract to Legal Review, and whoever asked for an
  approval hears its outcome. Contract emails leave out rows that are empty.
- **Contracts: notes in the online document.** Reviewers, Cyber TPRM included,
  can leave an internal note while reading a version in the browser.
- **Contracts: missing exhibits are named.** A drafted edit that points to an
  exhibit or schedule the contract does not have says so before it is applied.
- **Contracts: ask anyone to approve.** Legal can ask any active account by
  name, such as a business owner. Someone without a contract role gets access to
  that contract only: they read it in the browser and decide. Approval rules
  still need a person with the role, and auditors cannot be asked.
- **Contracts: a different person per approval rule.** A setting under CLM
  Settings > Approval rules. When it is on, a member of two groups cannot answer
  two rules of the same contract. It is off until switched on.
- **API: renewals without gaps.** `GET /contracts/renewals` returns `next_after`.
  Sent back as `after`, it continues behind the last contract read, so a date
  that changes between two pages no longer hides a contract. `offset` still
  works.
- **Contracts: tabs.** The contract page shows one part at a time: Overview,
  Document, AI review and risk, Approve and sign, Terms and renewal, Access and
  activity. Links and saved forms open the right tab; Show all shows the page
  as before.
- **Contracts: the next step.** A line above the tabs names the one thing to do
  now, with a link to it, or says who the contract waits on.
- **Contracts: people are found by typing.** Access, edit access, owners,
  approvers, replacements, approval rules and the hand-off of a notice letter
  no longer list every account. Type part of a name or email and pick from the
  matches; several approvers are added one after another. Only people who may hold the role are offered, and
  only to those who may assign it.
- **Contracts: procurement edits what it is asked to approve.** A procurement
  member asked to approve a contract can change the document in the browser,
  with Track Changes on, until they decide. Saving makes a new version, so
  Legal asks for approval again.
  In Intake and Drafting, any procurement member who can open the contract can
  edit it this way.
- **Edit contracts in the browser.** The newest Word version of a contract opens
  in an editor on the page; no Word license is needed. Track Changes is always
  on and cannot be turned off. The server compares every save with the version
  it was made from and refuses anything that is not a tracked change or a
  comment. Each save is a new version. Only people assigned to the contract can
  use it, never the other party. The menus of the editor itself are in English.
  With the web firewall's lockdown in enforcing mode the editor did not load,
  because its files were not on the list of allowed ones; they are now.
  Contracts longer than the window can be scrolled; only the first page showed.
- **Apply several drafted edits at once.** The AI edits drafted for different
  clauses are listed together on the contract page and go into one new version.
  Before, applying one made a new version and the other drafts could no longer
  be used. Drafts from an earlier version of yours still work while their
  paragraphs are unchanged.
- **Several contract clauses at once.** On the Vendor risk card, tick the
  playbook clauses, choose the wording, place, override and comment once, and
  add them all in one new version or let the AI draft the edits in one run. A
  comment entered with a draft now goes in with its edits.
- **Approvers review in the browser.** An approval request opens the exact
  version to approve on a read-only page with its tracked changes and
  comments, and the approver decides there. Word is not needed.
- **Signature places with DocuSign and Acrobat Sign.** Fields placed on the
  page go with the send even when they were not saved first. DocuSign
  signatures land inside the box drawn instead of above it, and Acrobat Sign
  gets the placed fields. A new button places fields on the signature lines.
- **Long drafted edits were cut off.** An AI-drafted edit longer than 2,000
  characters went into the contract without its end. Edits now go in whole. A
  draft too long for one AI answer is fetched in parts, and a draft that was
  cut before can no longer be applied.
- **Signers for both sides.** The signature form now has a row for the vendor and
  one for our side, with **Use my details**, and says when nobody signs for us.
  It says when nothing has been sent yet, and saving the field positions keeps
  the signers already typed.
- **Fixed: an approved clean copy was not used.** Prepare for signature made
  another copy each time it was pressed, so the approval never matched. It now
  locks the approved copy, and says which versions differ when it cannot.
- **Vendor's reply: one form.** On the secure link page the file and the message
  now go together with one **Send reply** button. Before, a chosen file was lost
  when the vendor pressed Send message.
- **Send to vendor.** A button at the top of a contract and in its Final review
  card leads straight to the form that shares a version with the vendor. Once the
  contract is locked, the button at the top is **Send for signature**.
- **Legal can skip the final review.** The Final review card can lock the newest
  version for signature as it is, for a reason that stays in the history. Tracked
  changes are accepted in a clean copy; required approvals still apply.
- **Contracts that wait for you.** A number beside **Contracts (CLM)** in the
  menu shows how many contracts wait for your approval or review.
- **See what an AI review is doing.** Running an AI review or a final review
  opens a window with every step and every clause: waiting, working, and what
  was found. A review now goes on when the page is closed. Drafting edits and
  asking a question show a window too.
- **Contract timeline.** Every contract shows its steps with dates and how long
  each took, and who it waits on: your team, the other party, or both, with
  their profile pictures. It is internal; the other party never sees it.
- **My CLM Tasks.** One list of what waits for you in contracts: approvals,
  signatures, replies, next steps and renewals to decide. In the sidebar and on
  the dashboard; it works without email.
- **Authorized Signers.** The Signing Authorities group is now called
  Authorized Signers. Pending Signatures also lists every contract the person
  signed, with the final copy and its certificate; opening one is recorded in
  the contract's activity.
- **Profile picture.** Everyone can add a picture on the Profile page. It shows
  as a small circle beside the name in user management. The picture is redrawn
  small, without the place and other data hidden in a photo, stored encrypted,
  shown only to people who are signed in, and deleted when the person leaves.
- **FAIR: clean up duplicate analyses.** The FAIR dashboard lists vendors with
  more than one analysis for administrators. The ones that are not kept become
  part of the history of the one that is.
- **Subprocessors: click the vendor count.** On 4th Party Risk the count opens the
  list of vendors that use the subprocessor, each with a link to its record and
  what the subprocessor does for it.
- **Subprocessors from a CSV file.** The Subprocessors tab of a vendor has an
  Import CSV button with a template to download (Subprocessor name, Domain,
  Description). A subprocessor whose domain is already known is linked to the
  vendor instead of being added again. The result lists every row.
- **Legal hold on contracts.** Legal and administrators can place a contract on
  hold with a matter and a reason. While it is on hold, the contract, its vendor
  and its signed copy cannot be deleted. Another person in Legal or another
  administrator releases the hold with a written reason, and whoever released it
  cannot delete that contract. Refused attempts are on the audit log.
- **FAIR dashboard: sort by any column.** Risk levels sort by severity, amounts
  and dates by value; rows without a value stay at the end.
- **Billing contact.** The Primary Contact card of a vendor also holds the name,
  email and phone number of the billing contact. They are in the vendor import
  and export, in `PUT /vendors/{id}`, and can be filled from a questionnaire.
- **CCPA: the reason is shown.** The CCPA card of a vendor shows the reason that
  was given when its scope or risk was last set.
- **Business-critical domains.** Administrators can mark other domains of a
  vendor on its score page. The light is not green until enough of each marked
  domain could be checked.
- **FAIR: a reason for another grade.** Submitting or importing an analysis with
  a grade that differs from the one the vendor's scores give now asks for a
  reason. The result page shows it with the analyst and the date. Import files
  can carry it in the new column `grade_reason`.
- **API: each past rating with its own scale.** `GET /vendors/score-history`
  returns `max_score` and `source` with every outside rating, so a change of
  rating company no longer distorts older scores.
- **Outside scan: how much was checked.** The score card, the vendor list and the
  history show what share of the checks could be made, and the areas that were
  not looked at.
- **ISO 27001 certificates are confirmed by a person.** The Documents tab lists
  the vendor's certificates, those sent with a questionnaire included. Cyber
  TPRM and administrators confirm one after checking it, or take that back;
  others read who did. Changing, switching off or deleting it ends the
  confirmation. Every decision is kept.
- **Loss scenarios (off by default).** A second way to look at vendor risk,
  separate from the FAIR analysis, whose figures it does not change. Switch it
  on under Admin > FAIR Defaults. A scenario says what could happen at one
  service, how often, and what each event costs; many simulated years give the
  average, the chance of any loss and what bad years cost. An event can happen
  more than once a year. There are no built-in rates: each needs its source,
  and administrators or Cyber TPRM approve a version with a reason. Without a
  known rate or cost the page says so instead of showing a figure.
- **Loss scenarios: evidence.** Questionnaires, certificates, ratings and your
  own checks count once each, only for the service and dates they cover, and
  the page says why the others do not count. Findings that disagree wait for a
  decision. Past evidence is never overwritten.
- **Loss scenarios: shared outages and insurance.** Scenarios looked at
  together count an outage of a shared supplier once. Your own insurance and
  contracts can be taken off with their deductible, share and yearly limit; a
  vendor's insurance is never counted. Scenarios go out and in as CSV.
- **Public registries.** A vendor's Documents tab can show what the FedRAMP
  Marketplace lists for it: service, status, impact level and date. The whole
  public list is downloaded once a day and compared on your server, so no vendor
  name is sent. Matches are suggestions: Cyber TPRM and administrators confirm or
  reject them, others read. A later change of status is shown. A listing changes
  no score and is no certificate on file. Off until the Scheduler job "Public
  Registries" is switched on.
- **FAIR form: stored zeros are kept.** A record count of 0 on the vendor or an
  older analysis came up blank even when its other counts were filled in, and
  the assisted analysis then stopped with an error. It stays 0 now. When all three
  are unknown, the page names the blank boxes and offers one button to enter 0.
- **FAIR: form and CSV import agree.** The import read two answers the form did
  not know, data classification and data sharing, so submitting an imported
  analysis again changed its result. The form now shows and keeps them. The
  assisted analysis no longer reads "medium of data" as a sharing answer, and an
  import saves the full cost breakdown.
- **FAIR import: "No" for ISO 27001 means no.** Text such as "No" or "false" in
  that column was saved as no but calculated as yes, which lowered the loss by
  45%. Yes, no, true, false, 1 and 0 are read now, anything else is refused.
  Check earlier imports that used text in that column. Negative or broken record
  counts are refused instead of read as 0, and the sample file imports.
- **FAIR: figures add up.** For a vendor under the $1,000 rule, frequency times
  loss per event gives the yearly loss before the limit. The page names the limit
  only when it lowered the amount.
- **Raw data export names CVEs.** The technologies section of the export wrote
  "Array" in place of the CVE numbers.
- **FAIR dashboard: active vendors and evaluations apart.** The expected yearly
  loss counts active (approved) vendors only. A second line shows vendors that
  are still being evaluated: what they would add. Inactive, rejected and
  unlisted vendors are named but not counted, and the list shows each vendor's
  status. A new draft no longer takes the vendor's completed figure out of the
  sum.
- **FAIR dashboard: one total for the company.** Administrators, Cyber TPRM and
  Legal see the latest completed analysis of each vendor, whoever made it, with
  the analyst's name. Legal sees those of vendors on file. Everyone else still
  sees only their own, and only the author can edit an analysis.
- **FAIR analyses keep their history.** Every save is kept with its inputs, its
  figures and what they were based on. The result page lists the saved versions
  and opens each of them. An analysis saved before this update keeps its state
  as the first version when it is edited.
- **Legal performs FAIR analyses of vendors.** Legal starts one from the
  vendor's page or the FAIR menu and edits its own. Analyses of others stay
  read-only for Legal; auditors and procurement are unchanged.
- **Signed images.** Each published build and its bill of materials are now
  signed. `docs/signing` has the public key, the commands to check an image and
  what a signature does and does not tell you. Checking is optional; nothing
  changes for an installation or an upgrade.
- **New certification type: CCPA Security Certification.** Choose it when you
  upload or edit a certification on a vendor's Documents tab. Like the other
  types it has an expiration date and is part of the certificate reminders.
- **CCPA questionnaire: Auto-Fill from the published policy.** An optional
  CCPA policy URL field in the form and beside the Auto-Fill button. The page
  is read and used to fill in the answers. Internal addresses are refused. When
  a website refuses the visit of this server and the AI provider is Anthropic,
  the provider's own page reader is asked, which honors the site's robots.txt.
- **CCPA questionnaire: attach a policy page.** Cyber TPRM and Legal can attach
  a web page saved as HTML, a PDF or a CSV file on the assessment page, and run
  Auto-Fill on it. For Legal, Auto-Fill reads the page and the attached files,
  not the vendor's certificates. Upload, download and removal are audited.
- **Questionnaires: take back an answer.** In a pick-one question, choosing the
  selected option again clears it. The question counts as unanswered again and
  its follow-up questions close.
- **HTML files as certifications.** Accepted only after a virus scan that ran,
  also when scanning is switched off or set to let files through. The app never
  displays such a file; it can only be downloaded.
- **Vendor page.** A Reject button, and a confirmation that names the vendor
  before Approve, In Review, Eval and Reject. Auditors can read Documents,
  Assessments and Case Management; every download is logged. People who sign
  contracts get a Pending Signatures card on the home page.
- **Assessment email.** It names the sender, the number of questions and the
  time needed (new variables `sender_name`, `question_count` and
  `time_needed`).
- **Certificate reminders: choose who gets them.** Every active Cyber TPRM
  user, a list of up to 20 email addresses, or both, set on the Scheduler page.
  Certificates of insurance filed by hand are included, and appear in Cyber
  To-Do.
- **FAIR results show what your notes changed.** The result page lists each
  control note that was counted, the words it was read from and its effect.
- **Locked accounts can be unlocked.** Admin > Users shows until when an
  account is locked. Unlock opens it at once, and a password reset ends the
  lock. Only a super administrator can unlock an administrator's account.
- **GRC tasks can be canceled and reopened,** and policy details, including the
  review frequency, can be changed without a new version.
- **Contracts: check the certificates again.** Legal can repeat the certificate
  check of a recorded signed copy after an update.
- **The in-app guide (Documentation) describes 3.1.0 and covers the Legal
  modules.** It still described 2.6.2: many menu paths and button names were
  out of date, and the CCPA and contract (CLM) pages were missing from its
  contents list. The menu, button and field names it quotes exist in the application.
  New or rewritten: the Legal section, CCPA vendors from scoping to closed
  gaps, creating and importing contracts, playbook, AI review and runbooks,
  final review, Word for the web, signing authorities, Acrobat Sign, renewals
  and notice letters, certificates of insurance, effective terms, deletion,
  CLM settings, a map of the Admin Portal, departed users, dark mode, and
  more questions, troubleshooting rows and glossary terms. All eight
  languages are updated. The printed contents list now follows the one on the
  page, in the reader's language.
- **Contracts: a restricted contract leaves a line on the vendor's Documents
  tab, and read access is asked for there.** Restricting a contract is the
  switch for the few contracts that are extremely sensitive; it is off for a
  new contract, and without it Cyber TPRM and administrators read a vendor's
  contracts as before. A restricted, signed contract is now listed on the
  vendor's Documents tab for administrators, Cyber TPRM, procurement, legal
  and auditors as a line with its type, its start date and its end date: no
  title, no other party, no file. From that line a person asks for temporary
  read access with a written reason. The legal owner and the people on the
  access list are told by email and answer on the contract's Access card:
  read access until a date (at most 30 days, read only, as before) or
  declined with a note. The person who asked is told either way. One open
  request per person and contract; every step is in the contract's activity
  log and the audit log. New table `contract_access_requests`.
- **Contract access policy (CLM).** One policy now decides who may read,
  review and manage contracts, and every page, list, file download, dashboard
  figure, email and API call asks it. Two settings, under Contracts > CLM
  settings > Access policy:
  - **Small team** (the default) keeps the rules as they were: administrators,
    Cyber TPRM and Legal manage contracts; Procurement works on intake and
    drafting and reads the rest. Nothing changes on upgrade.
  - **Enterprise** separates duties: only Legal manages contracts, Cyber TPRM
    reads and comments, Procurement works on intake and drafting, auditors
    read, and an administrator account has no access to contracts of its own.
    A version is locked for signature only after an approval package was
    approved. The settings page shows what the change means for each person
    before it is made.
  Tightening the policy applies at once. Loosening it is only proposed and
  takes effect when a second person from the Legal group confirms it. The
  policy revision in force is written to the activity log with each lock for
  signature.
- **Restricted contracts (CLM).** A contract can be restricted to its legal
  owner and a named access list, with a reason. A restricted contract is left
  out for everyone else: lists, counts, the renewals view, linked agreements,
  the dashboard (cached figures are kept apart per audience), the parent
  selector, name suggestions, renewal and insurance emails, file downloads
  and the API (an API token never reaches a restricted contract). Opening its
  address shows a notice that names nothing. Approvers, delegates and the
  person handed a notice letter are added to the list automatically, and the
  last person who manages the contract cannot be removed. A person without a
  contracts role can be added to read one contract only.
- **Exceptional access (CLM).** Only a super administrator can open a
  contract they are not allowed to see, and only by giving a written reason
  (see Security below). The access ends by itself after a set number of
  hours (4 by default, 1 to 24), is written to the contract's activity log and
  the audit log, is reported by email to the legal owner and the access list,
  and stays on a review list until a second person has reviewed it. It gives
  reading rights only to someone whose role does not manage contracts.

- **Contract duties follow account changes (CLM).** When an account is
  deactivated or deleted (through SCIM, by an administrator, or by a scheduled
  action) or loses the role a duty needs, one handler takes care of that
  person's contract duties, and a daily check catches changes made anywhere
  else. Nothing is reassigned automatically:
  - A pending approval is released. The approval package stays open and the
    contract cannot be locked for signature until the legal side names a
    replacement or withdraws the package. Decisions already made stay on the
    record, and the replacement sees them.
  - A legal owner or procurement owner of an open contract, and an in-app
    signature still owed, go to a queue on the contracts list. The legal side
    names the successor on the contract page; a signer is never replaced by
    the system.
  - Edit rights, access list entries, a notice letter handed to that person
    and a policy change they proposed are taken back.
  - Reporting the same change again (an identity provider often repeats it)
    creates no second task. Activating the account again restores nothing:
    duties are assigned again by a person.
  Every step is written to the contract's activity log and the audit log, and
  the people who manage contracts get one email per change.

- **Changed: Cyber TPRM no longer manages contracts under the Small team
  access policy.** Administrators and Legal manage contracts; Cyber TPRM reads
  and comments, as under Enterprise, and can still be asked to approve.
  Cyber TPRM can no longer edit, upload, change a status, restrict a contract,
  change an access list, take exceptional access or be the legal owner. A
  contract whose legal owner was a Cyber TPRM user (and not also Legal or an
  administrator) gets a handover task on the account changes list, so a
  manager can take it over. The access policy texts and documentation say so.
- **Security review fixes.** A stakeholder handing their role to a colleague now
  searches by name or email only (at least 3 characters, 5 results, rate
  limited) and no longer sees usernames; full user search is unchanged for
  admins, procurement and legal. Only admins and Cyber TPRM can snooze a to-do
  item from the home page, as on the To-Do page. A FAIR analysis that uses the
  AI estimates now takes the figures from the stored AI result (the same
  user's, at most a day old) instead of numbers sent by the browser, and the
  audit log records which result was used. GRC report sections are saved with
  every HTML attribute removed. The crontab sync writes only through the
  image's checking helper, with no fallback to a plain copy tool.
- **Vendor search on the contract forms.** The vendor on New contract and in
  Edit details is now a type-ahead instead of a long list. It finds a vendor by
  company name, domain (sister domains included), primary contact email or
  primary contact name, and shows the contact that matched. Text that is not
  chosen from the list links no vendor, and the form says so. The same vendors
  as before are offered (every vendor that is not rejected), only to people who
  may file or edit the contract.
- **ModSecurity 2.9.17.** The web application firewall module is built from
  the new upstream release (checksum pinned), as the advisory check requires.
- **New: Adobe Acrobat Sign connector.** Contracts can be sent for signature
  through your own Acrobat Sign account, beside the built-in e-signature and
  DocuSign. Only the sender needs an Acrobat Sign license. An administrator
  enters the API application's ID and secret under Legal > CLM Settings and
  connects once by signing in to Acrobat Sign (OAuth). The connector sends the
  same locked PDF, never sends an agreement twice when an answer is lost,
  reads the status every 15 minutes (or within a minute with the optional
  webhook), and brings the signed copy with its audit report back into the
  contract, which becomes Executed. Declined, cancelled and expired agreements
  close and leave the contract ready to send again; legal can cancel an
  agreement from the contract with a reason. The client secret and the
  sign-in are stored encrypted. New scheduled job: CLM Acrobat Sign Status.
- **Procurement/Sourcing owner next to the legal owner.** A contract's
  procurement owner, now labeled Procurement/Sourcing owner, can be set right
  under the legal owner in Edit details and in the New contract form, and the
  contract summary shows it. It follows the same rules as before (who may set
  it, who may be chosen) and is recorded on the activity log.
- **New: People who leave are handed over, not erased.** Removing a person in
  Admin > Users, or a SCIM DELETE from the identity provider, now keeps the
  account as departed: it can never sign in again (password, two-factor,
  administrator flags, groups, sessions, API and embed tokens are taken
  away), its email is cleared and its user name freed, it leaves every list
  of people, and its name stays so every record still says who created,
  approved or did it. What the person was responsible for (vendors they
  requested, stakeholder seats, scheduled-action assignments, open Cyber
  tasks, open GRC work, control, policy and risk ownership, policy approval,
  audit lead, Posture tenant access) becomes unassigned and is written to a
  permanent handover ledger with the role they held. The new Admin > Departed
  users page lists each departure (who, when, removed by whom, groups held)
  and its records: select some or all and give them to a person allowed to
  hold them, or close the ones no longer needed with a note. A record changed
  by someone else in the meantime is left as it is. The removal dialog can
  still hand everything to one person at once. Closed work is history and is
  not touched; contract duties go to the contract handover queue as before.
  Every removal, reassignment and closing is in the audit log. A plain
  deactivation changes none of this.
- **New: Import executed contracts from another system.** Contracts > Import
  executed contracts takes a ZIP holding `contracts.csv` and the contract
  files, or a CSV alone whose `file` column holds https links. Each row is
  matched to a vendor by vendor ID, ERP supplier ID, domain (sister domains
  included) or exact name; where two vendors share a name, the row waits for
  you to choose one. A preview shows every row with its vendor, its file, the
  digital signature check and anything to fix, and nothing is created until
  you confirm it. The import then runs in the background (a job every minute)
  as the person who confirmed it: each contract is created as executed,
  expired or terminated, with its file as version 1, its execution evidence,
  its renewal terms and notice deadline, a master agreement linked by its
  legacy reference, and restriction when asked. A row without a file is
  recorded as executed without a signed copy; a row that fails half way
  leaves no contract behind. A file must be a PDF of at most 10 MB and pass
  the malware scan; a digital service whose signature does not check needs a
  written override reason. Links are fetched over https from public addresses
  only. Importing the same file again skips every contract already imported.
  A template ZIP with an example `contracts.csv`, a README of every column and
  two sample PDFs can be downloaded from the page and imported as it is to
  try it. Only people who manage contracts may import, and an upload's
  preview is seen and confirmed only by the person who uploaded it.
- **New: Imported contracts start inactive.** An imported contract is seen
  only by the person who imported it and by administrators, and it is in no
  list, count, dashboard, report, reminder, renewal job or API until it is
  activated. The import page lists the contracts waiting for activation;
  select several (or all) and activate them together. A contract under a
  master agreement is activated with or after its master. On activation the
  signed copy is filed with the vendor. Until then an inactive contract can
  be deleted at once by its importer or an administrator, after accepting a
  disclaimer; the contracts list says how many wait for activation.
- **New: Deleting a contract takes two people.** An active contract can now
  be deleted, never by one person alone. When Legal asks, an administrator
  decides; when an administrator asks, the contract's legal owner or someone
  in Legal decides. The requester never decides their own request. Both
  accept a disclaimer, the request needs a reason, it ends after 14 days
  without a decision, the second person can turn it down with a note, and
  the requester can withdraw it. The people who may decide are emailed and
  find the request on the contracts list. A contract that other contracts
  sit under, or that relations or terms of other contracts point to, cannot
  be deleted until those are moved or removed. Every deletion keeps a
  permanent record (title, reference, vendor, the people, reasons and
  disclaimers, and the SHA-256 of every file, never the content), is in the
  audit log, and leaves the signed copy filed in the vendor's documents.
- **New: Auto Attribution for imported contracts.** When the AI platform is
  enabled, the import page offers Auto Attribution: select rows of a preview,
  or contracts waiting for activation, and the AI proposes the vendor each
  one belongs to, from every vendor in the database whatever its status,
  with its confidence and reason. The AI sees the row's facts, the start of
  the contract's text (none for a restricted contract) and a shortlist of
  likely vendors, and only a vendor from that shortlist is accepted. Nothing
  changes until you accept the proposals you agree with; an accepted vendor
  on an inactive contract is on its activity log. The usage log and monthly
  limit apply. Without the AI platform the button is not shown.
- **New: Temporary read access to a contract.** Legal, Procurement and
  administrators can let one person read a contract they can open themselves,
  with its files and history, until a chosen day at most 30 days away. It is
  given from the contract's Access card with a written reason.
  - The person can read and download, and change nothing, whatever their
    role; every change they try is refused. Bulk actions leave the contract
    out for them.
  - It cannot be passed on, given to oneself, or given to someone who can
    already open the contract. It ends by itself on that day, or earlier when
    the person who gave it or Legal ends it.
  - The legal owner and the people on the access list are emailed. Each step
    is on the contract's activity log and the audit log. It never counts as a
    place on the access list.
- **New: Effective terms on every contract.** A master agreement, its orders
  and later amendments can each state a different value for the same term (an
  incident notice period, a deletion deadline, a liability cap). The new
  Effective terms card answers which one governs this contract on a chosen
  day, and from which passage.
  - Legal records a term with the section it is in and the quoted passage,
    optionally narrowed to one agreement under this one and to a period. It
    counts once a legal user confirms it.
  - Legal records how agreements relate: this one amends, supersedes,
    incorporates, renews or applies to another, for all of it or for one
    agreement under it, from and until a date. The existing parent link stays
    as it was, for navigation.
  - Only confirmed terms of signed agreements count; a draft has no effect.
    One term replaces another only when a recorded relation says so, or, in
    the same agreement, when it is narrower or replaces an earlier entry.
    Otherwise different values are shown as a conflict, never guessed from
    upload or entry order. The replaced passage is shown with the answer.
  - When one of the agreements involved is restricted and a person cannot open
    it, Legal, Procurement and administrators see "Restricted source: ask
    Legal" for that term, with nothing of the hidden agreement. Anyone else
    does not see the term at all, so they cannot tell that a restricted
    agreement exists.
  - Terms and relations are voided with a reason, never deleted, and every
    step is on the contract's activity log and the audit log.
- **Insurance is judged by the certificate in force today.** The contract
  insurance card, the dashboard's insurance gaps and the cyber cover that FAIR
  reads used the certificate with the latest expiration date, so an early
  renewal certificate with a higher limit counted before its first day.
  - The certificate whose period covers the day is the one judged. A
    certificate that starts later is shown as "also on file" with its dates and
    counts from its first day.
  - A certificate about to expire is no longer reported as a gap when the
    renewed one is on file and follows without a break.
  - A certificate that has not started is its own status ("Not started") and a
    blocking gap.
  - FAIR takes a cyber limit only from a certificate in force. An expired,
    undated or not yet started certificate is never used automatically; enter
    the figure by hand when it should count.
  - Expiry reminders are unchanged: they follow the certificate that runs
    latest.
- **An auto-renewing contract is no longer marked expired on a Terminate
  decision alone.** Such a contract ends only by a notice given in time. The
  daily renewal job now marks it expired when a standing non-renewal or
  termination notice sent by the notice deadline is on record. With no notice,
  a late one or only a voided one, the contract is held: it stays Executed with
  its dates and decision, the activity log records it once, and the owners get
  one email. Legal settles it by recording the notice with its proof, changing
  the decision, or ending the contract by hand. The dashboard also lists a
  contract whose notice went out after the deadline ("Ending, notice sent after
  the deadline"). Contracts without a notice period and fixed-term contracts
  expire as before.
- **Execution evidence states file integrity and certificate trust
  separately.** A signed copy whose signatures are intact but whose
  certificate could not be traced to a trusted authority was shown as
  "Verified" only. The Execution evidence card now has two more lines,
  "Integrity of the file" and "Signing certificate", and the contracts API
  adds `integrity`, `certificate_trust` and `review` beside the unchanged
  `source` and `assurance`. Stored records and files are not changed.
- **Fixed: dark mode, expanded details of a Shadow SaaS application.** On
  the New applications page the opened details stayed light until the pointer
  moved over them, then turned dark with dark text that was hard to read. The
  details are now a steady gray one step lighter than the rows, the same with
  the pointer over them or away, with readable text, on both Shadow SaaS
  application lists.
- **Documentation:** the in-app documentation has new pages, in all eight
  languages, for the contract access policy (with restricted contracts and
  exceptional access), contract duties when an account changes, approval
  rules and steps, execution evidence and corrections, and the DocuSign
  connector with its setup steps. The translations of the upgrade steps on
  the Version page were reviewed and corrected.
- **Security: the firewall's audit log is no longer opened by a root
  process.** Apache's parent process runs as root and opened the ModSecurity
  audit log inside a directory that belongs to the web user. A link planted
  there by code running as the web user was followed with root's rights at
  the next reload, which could create or append to any file in the container.
  - The audit log now goes through a small program
    (`/usr/local/sbin/fairtprm-audit-sink`) that writes the same file as the
    web user. The debug log (off by default) moved to Apache's own log
    directory.
  - The helper that writes the firewall configuration refuses a log file in
    the web user's directory and any program but the audit sink, and empties
    the log as the web user.
  - The entrypoint no longer creates, owns or copies files in that directory
    as root, and a configuration saved by an earlier version is pointed at
    the audit sink at the next start. The audit log's content and location
    do not change.
- **The container runs with six kernel capabilities instead of Docker's
  default fourteen.** `docker-compose.yml` and the `docker run` example in the
  README drop every capability and give back CHOWN, DAC_OVERRIDE, FOWNER,
  SETGID, SETUID and KILL: what the entrypoint needs to prepare the volumes
  and what the database, the antivirus, the scheduler and the web server need
  to run under their own users. Raw network sockets, device nodes, chroot and
  low ports are no longer available to the container. On an existing
  installation add the `cap_drop` and `cap_add` lines from the new
  `docker-compose.yml` and recreate the container. `no-new-privileges` is not
  set: the web user changes the scheduler and firewall files through two
  narrow `sudo` rules.
- **Fixed: the stored version value stayed at the version of the first
  installation.** `app_config.app_version` was written once and never
  refreshed; the schema file now sets it.
- **SBOM wording:** the usage class `present` is now described as part of the
  base system that the application code does not call (the system itself may
  use it), not as "not reached", which read as removable.

- **Fixed: a backup restored on another instance kept most data on the old
  encryption key.** Restoring a backup on an instance with a different
  encryption key asks for the source key and re-encrypts the data. That step
  covered three tables only (FAIR results, protected settings, two-factor
  secrets). Everything else stayed unreadable: contract files and their
  analysis, signatures, vendor documents, uploaded evidence, mirrored Shadow
  SaaS records and more (in our test copy, 64 of 1.5 million values were
  moved).
  - Re-encryption no longer works from a list of columns. It reads every text
    and binary column of every table and re-encrypts a value only when its
    authentication code verifies with the source key, whether the ciphertext
    is the whole value, sits inside JSON or a serialized array, follows a
    prefix, or is raw binary. Ordinary data cannot verify and is never
    touched; a row's own "last updated" stamp is kept.
  - A wrong source key is now refused with its own message instead of
    reporting success with nothing re-encrypted.
  - Entering the source key always scans everything, so a restore that
    stopped half way, or one made by an earlier version, is completed by
    restoring again with the key. A second run finds nothing left to do.
  - The success message counts the values moved, and tables that could not
    be written are named.
  - Tested by restoring a 270 MB backup into a new instance with another key,
    through Admin > Backup: 1,527,625 values in 52 columns of 16 tables moved
    in about three minutes, with decrypted contents identical to the source.

- **Fixed: genuine DocuSign copies were reported as changed after signing.**
  DocuSign adds validation data (certificates and revocation answers for
  long-term validation) after its signature. The signature check treated
  those bytes as a change, so a real DocuSign PDF was held back until a
  reason was given, and a copy fetched by the DocuSign connector was recorded
  as "Accepted over a failed check". The check now recognizes validation
  data and nothing else: the added bytes must parse completely, may replace
  only the catalog, the Info entry and the metadata, must leave every other
  catalog entry as signed, and must not remap or free a signed object. Any
  other addition after a signature is still reported as modified. Found in
  the first test against the DocuSign service itself.

- **Fixed: admin dialogs closed on a click outside them.** In Admin > Users
  (Create, Edit, Assign Groups, Delete), Admin > Groups (Create, Edit,
  Permissions) and the UpGuard schedule help in Admin > SRS, a click on the
  dimmed area around a dialog closed it and threw away what had been typed.
  The dialogs now close only with X, Cancel or Escape.

- **Fixed: admin links vanished on hover in dark mode.** A hovered link on
  the admin page took the theme's footer color, which dark mode turns
  near-black. Hovered links are now white in dark mode.

- **DocuSign connector (CLM).** The version locked for signature can be sent
  through your own DocuSign account instead of the built-in e-signature. An
  administrator connects it in Legal > CLM Settings (integration key, user ID
  and RSA private key of a DocuSign app, developer or production environment;
  saving tests the connection at once). The private key, the Connect HMAC key
  and the access token are stored encrypted and never shown again.
  - Sending uses the same checks, the same locked version and exactly the same
    PDF as the built-in e-signature. Signature fields come from the signature
    spots in the document; a signer without one gets a field at the foot of
    the last page. Signers get DocuSign's own email and sign there, in order
    or all at once, and the envelope expires after the chosen number of days.
  - No envelope is sent twice. A transaction ID is stored before DocuSign is
    called; when the answer is lost or DocuSign is unavailable, the envelope
    is looked up by that ID first and only then posted again with the same
    ID, a limited number of times.
  - A new scheduled job (CLM DocuSign Status, every 15 minutes) reads each
    open envelope at most once in 15 minutes. Optionally DocuSign Connect
    posts status messages to `api/docusign-connect.php`: a message is accepted
    only when its HMAC-SHA256 matches the stored key, a repeated message is
    handled once, and nothing in a message is believed: it only makes the
    connector read that envelope from the DocuSign API.
  - When the envelope is completed, the combined PDF (documents and
    certificate of completion) is downloaded, kept byte for byte, checked like
    an uploaded signed copy, filed, and the contract becomes Executed with
    execution evidence. Declined, voided and expired envelopes close with the
    reason and leave the contract ready to be sent again. The legal side can
    void an envelope with a reason and read the status on request.
  - While an envelope is out, the contract cannot be unlocked, sent again or
    recorded as signed elsewhere; void the envelope first.
  - Limits of this version: one PDF per envelope, no embedded signing, no
    DocuSign templates, and the outgoing hosts `account.docusign.com`,
    `account-d.docusign.com` and `*.docusign.net` must be reachable. DocuSign
    is a trademark of Docusign, Inc.; this product is not affiliated with or
    endorsed by Docusign, Inc.
  - Schema: `contract_docusign_envelopes`, `contract_docusign_events`
    (`v3.1.0.sql`).
  - Coming back from DocuSign's consent page, CLM Settings tests the
    connection at once and shows the result on the DocuSign card.

- **Approval rules and steps (CLM).** Legal > CLM Settings has a new card,
  Approval rules, for the people who manage contracts. A rule says that
  contracts of a type (or any type) worth at least an amount (or any amount)
  need the approval of one named person, or of any one member of a group, at a
  step from 1 to 5. With no rules nothing changes.
  - Steps run in order. Approvers in the same step are asked together; a later
    step is asked, and can decide, only when the earlier one is done.
  - When approval is asked for, the form lists the rules that apply and who
    can answer for each. A rule cannot be skipped: without an approver for
    every rule the request is refused, the requester cannot answer for a rule,
    and withdrawing a package does not lift what a rule requires.
  - A contract with no value, or with a value in another currency than the
    rule's, counts as over the amount.
  - Approvals are tied to the contract's type, value and currency as well as
    to the exact version. When one of them changes, the package no longer
    counts and approval is asked for again.
  - The rules are checked when the version is locked for signature and again
    when it is sent for signature (built-in e-signature or DocuSign), against
    the contract and the rules as they are at that moment.
  - A replacement for an approver who left takes over the same step and rule.
  - Adding, switching off and deleting a rule is written to the audit log.
  - Schema: `contract_approval_rules`, `contract_approvals.step_no`,
    `rule_id`, `notified_at`, `contract_approval_packages.terms_hash`
    (`v3.1.0.sql`).

- **Execution evidence after the fact (CLM).** The Execution evidence card on
  a contract now lets the legal side put the record right.
  - **Record the signed copy later.** An executed or expired contract with no
    signed copy on record (executed before evidence was kept, or marked
    executed with a reason) can take the PDF once it is found. The file gets
    the same signature check as any copy signed elsewhere, becomes the
    evidence in force and is filed with the vendor. The contract's status and
    dates do not change.
  - **Correct the details.** The signing date, the signers and the reference
    typed in with a copy signed elsewhere can be corrected with a reason. The
    file is never changed; old and new values go to the activity log and the
    audit log.
  - **Rescind.** When the record is wrong (wrong file, wrong contract, a
    signature without authority), one legal user asks for a rescission with a
    reason and a second legal user confirms it; the person who asked cannot
    confirm, and the request can be dropped. An executed contract then goes
    back to Negotiation, unlocked. An expired or terminated one keeps its
    status. The file stays on record, marked as no longer the executed copy,
    and the card keeps showing who rescinded it and why.
  - Schema: `contract_execution_evidence` gets the `rescinded` value and the
    `rescind_*` columns (`v3.1.0.sql`).

### Changed
- **FAIR: one analysis for each vendor.** Starting an analysis for a vendor that
  has one opens it. A form, a CSV import or a completed questionnaire updates
  the existing analysis instead of adding a second one, also when the vendor's
  name is spelled differently but its domain is the same. Earlier results stay
  in the history with who saved them.
- **FAIR: administrators and Cyber TPRM can change any analysis.** Before, only
  the author could. Legal still changes only its own.
- **FAIR: a draft no longer replaces a completed result.** Changes saved as a
  draft are kept beside the result, which stays in use until they are
  submitted. If someone else saved the analysis meanwhile, the form says so.
- **Contract import never guesses.** Every contract needs a start and an end
  date. Dates may be written as 2027-01-01, 1/1/2027 or Jan 01, 2027; when day
  and month could be swapped, the page asks which comes first. Any other fact
  the file leaves out is asked, and the contract waits until it is answered or
  marked as unknown. Previews made before this update must be uploaded again.
- **FAIR: old drafts are deleted.** A draft that was never completed is deleted
  once it has not been changed for 5 days. The first run deletes every such
  draft on file, so open and save the ones you still need before you upgrade. An
  analysis that was completed before is kept. The daily job FAIR Draft Cleanup
  can be switched off under Admin > Scheduler.
- **FAIR dashboard: completed analyses only.** Drafts are listed under Reports.
  A newer draft no longer hides the completed analysis of a vendor.
- **Contract terms: long chains are reported.** When a chain of amendments is
  too long to follow to its end, the terms card says so.
- **Outside scan: email counts only where email is received.** SPF, DMARC, DKIM
  and the other email checks apply to a domain with an MX record. There, a
  missing SPF or DMARC record now always lowers the score. For a domain without
  one the email area does not apply and is left out. Scores change with the next
  scan.
- **Breach monitor: shared subprocessors.** The monitor now follows a
  subprocessor when at least two active vendors use it, so long imported lists
  do not flood the alerts.
- **Contract risk card names the parties as the document does.** The guidance
  lines (what to include, fallback, red line) now use the document's own word
  for the vendor, as the clause text already did.
- **Contract import ignores the placeholder vendor number.** Approved vendors
  without a vendor ID share 99999. A row with that number could be matched to
  the only vendor holding it; the row's other details now decide.
- **Ratings provider named only where it is used.** The note on the
  infrastructure score settings names no other provider, and pages fall back
  to "Outside rating" instead of a brand.
- **Email the team when a vendor submits an assessment (optional).** Admin >
  Email Settings > Vendor: to active Cyber TPRM users, to a list of addresses,
  or both. Off by default. The email names the vendor and the assessment and
  links to the answers; it holds no answers.
- **FAIR asks instead of guessing.** Text such as "No response" in the sharing
  question no longer counts as a No, which held some figures at $1,000. A
  control that the same note takes back ("MFA enforced; no MFA for payroll")
  lowers nothing, and the result page names both parts. An analysis without
  records and without a business impact is no longer saved as $0 a year: the
  form, the CSV import and the assisted analysis ask for the impact. The server
  also requires the security grade.
- **FAIR shows more of how a figure came about.** The result page shows the
  yearly loss before the organization's own rules (such as the vendor's tier),
  a grade that differs from the vendor's scores, and the suggested insurance as
  it was saved. The list of versions shows what each save changed. Saved
  figures stay as they are; the dashboard lists those to submit again.
- **Certificates have a first day and a scope.** A certification document can
  record from when it is valid and whether it covers the service in use. An ISO
  27001 certificate that starts later or covers something else lowers no FAIR
  figure.
- **FAIR form keeps what was typed** when the server refuses a submission.
- **Combined score.** A scanner score of 0 counts as a result. An outside
  rating above its own scale is left out instead of read as the highest score.
  The score history API returns scanner scores of 0 as well.
- **One insurance suggestion everywhere.** FAIR pages, reports, summaries and
  exports now suggest the same cyber insurance as the contract page: one major
  incident or three times the yearly loss, whichever is more, rounded up to a
  usual policy limit. Saved results show it without being submitted again. The
  Recover score of an insured vendor can go down, because its cover is compared
  with the higher figure. What a vendor must carry stays in its contract.
- **FAIR figures on the contract page.** The Vendor risk card shows legal, Cyber
  TPRM and administrators the vendor's expected loss per year, the cost of one
  major incident and a recommended cyber insurance limit, and warns when the
  contract or the vendor's certificate has less.
- **A certificate of insurance filed by hand counts.** The upload asks for its
  limits, and contracts and FAIR check it like a returned one.
- **FAIR counts the external rating once.** It is part of the security score, so
  it no longer adds a second bonus or penalty. The form asks whether your data
  is shared with the vendor, and the $1,000 yearly limit needs a clear No.
- **FAIR dashboard and report page redesigned.** The dashboard shows the
  expected yearly loss, the vendors by risk level and one list with filters.
  The report opens inside the application and prints as a clean sheet.
- **The executive summary opens at once.** The report with its figures shows
  immediately and the written part fills in. The text is shorter, and if the AI
  fails the report stays open and says why.
- **An outside rating is removed when its source is switched off.** The next
  time a vendor is scored, a score left by a switched-off source such as
  UpGuard is removed from its pages, average and FAIR figures. Past scores are
  kept for the compliance report.
- **GRC contributors** get their own menu and home card. Auditors no longer see
  actions they cannot use. Monitors need an integration, ask before a run and
  follow a changed frequency.
- Audit reports use AI only when asked, with the new **Draft with AI** button.
  Before, opening the report started an AI job each time.
- Framework cards show **Question Readiness** and framework reports show
  **Requirement Coverage**, each with the numbers behind it. Both were called
  compliance although they count different things.
- Policy text is shown formatted, and the GRC menu opens on GRC pages.
- FAIR result pages use the layout of the rest of the app and state the grade
  factors the model really applies (D 1.6x, F 2.2x).
- The company and vendor searches on GitHub run only once a GitHub token is
  saved.
- `docker-compose.yml` no longer has a `build` section: the image is pulled.
- The unused sign-in type field under Admin > General is gone.
- **Operating system: Ubuntu 26.04 LTS** (was Debian 12), with standard
  security maintenance until 2031. The image has fewer open operating system
  advisories: 214 distinct CVE entries matched its packages on the day of the
  switch, against 505 for the previous image (5 against 22 rated Critical and
  50 against 160 rated High by NVD). The image is also smaller (about 494 MB
  against 653 MB) and has 4 layers.
- **MariaDB 11.8** (was 10.11). The data directory is upgraded automatically
  at the first start; see the upgrade notes above.
- **PHP 8.5 from the Ubuntu archive** instead of a third-party repository, so
  its security patches come from the distribution with the other packages.
- **ModSecurity 2.9.16** is still built from the checksum-pinned upstream
  release in our own image build, now against the Ubuntu libraries.
- **LibreOffice 26.2** (was 7.4) for contract comparison and PDF conversion,
  and **OpenSSL 3.5** (was 3.0).
- **Version page:** the upgrade steps now say that the new image upgrades the
  database folder and that a downloaded backup is the way back. A container
  still on the older database server gets a notice that the Upgrade button
  does not change the operating system.
- **Contracts signed with Adobe Acrobat Sign are traced to Adobe's signing
  authority.** The signature check now trusts Adobe Root CA G2, which public
  certificate lists do not carry, so a genuine copy that leads to it is no
  longer shown with "a certificate could not be traced to a trusted
  authority". The certificate is used for signed PDF files only, never for web
  connections, and Adobe certificates that only unlock form features are not
  accepted as a signature. Copies recorded earlier keep their recorded result.

### Security
- **Contracts: the PDF is compared with the Word file before signing.** Text
  that a Word file only shows when it is laid out, for example from a field, a
  list label, a chart or imported content, is now listed above the Send button.
  The person who sends the contract confirms it, also for DocuSign and Acrobat
  Sign. Most contracts show no list.
- **Contracts: Word files must show everyone the same text.** A Word file that
  is built so that Word or the PDF would show other text than the one checked
  here is refused on upload. Until now such text could be in the PDF that is
  signed without being listed as a change. Files saved as "Strict Open XML"
  are refused too; save them as a normal Word document.
- **Contracts: no hidden names in the copy for the other party.** A Word copy
  sent or downloaded for the other party no longer lists people whose comments
  were left out, their account addresses, or the file's author and company.
- **Contracts: stricter check of documents from the browser editor.** Content
  put where Word does not show it, or behind marks that are not real tracked
  changes, is refused. So is a document type declared in another encoding.
- **Uploads by file name.** The wider CSV check accepts text only. A web page
  or a script with a .csv name is refused, so the name is no way around the
  required virus scan for web pages.
- **Oversized pages and files.** The size limit for a web page the server reads
  now counts the unpacked size, and a CSV file made of millions of empty rows
  can no longer use up the memory of a request.
- **Stakeholders saw too much on two pages.** The Detailed Summary showed them
  certificates, assessment answers and document text, and the SRS Details page
  FAIR figures. Both now show only what the vendor page shows them.
- **FAIR pages follow the menu rule.** Stakeholders, procurement, legal and
  auditors could open the FAIR pages by typing the address.
- **Firewall.** Scanner blocking, rate limiting and trusted addresses no longer
  switch each other on or off, and the page shows the live state. An unreadable
  address range is refused; it used to stop the web server from starting. Rules
  added by hand survive a regenerated whitelist. Email templates can be saved
  with the firewall on.
- **The guide's pictures need a sign-in,** and error messages of AI providers
  and integrations are no longer shown to users.
- **First start: two secrets are no longer written to the container log.** The
  first start of a new installation printed the encryption key and the portal
  administrator's password, and Docker keeps that output. The log now says how
  to read them from `persistent/config/.sensitive`. If your first start log was
  sent to a log collector, delete it there, and change the administrator
  password if it is still the first one.
- **Vendor page tabs follow the role on the server.** A stakeholder could open
  the Documents, Risks and Assessments tabs of their own vendor by typing the
  tab into the address, and see the names and dates of the files on record. A
  tab that is not offered is no longer sent. File contents were always refused.
- **Document upload checks the document type.** Procurement and legal users can
  file contracts only, as the form and the edit page already required.
  Reading prices from a stored document with AI follows the same rule.
- File ids of uploaded vendor documents come from the secure random source.
- **Security review of 2026-12-22 (source review and live testing of the whole
  application).** The fixes below came out of it. Each has a regression test
  that was shown to fail on the old code. Unless a line says otherwise, the
  flaw is older than 3.1.0 and the 3.0.1 and 2.6.2 lines get the same fix on
  their own branches.
- **Backups, single sign-on and the SCIM token are for super administrators
  only.** An administrator who is not a super administrator could download or
  restore a database backup, change the identity provider settings, or make a
  new SCIM token, and each of the three is a way to become a super
  administrator. The two settings pages, their forms and the backup download
  are now refused to other administrators (HTTP 403, audited) and are no
  longer offered in the settings home, the menu or the search palette.
- **Sign-in: one address is slowed down before an account is locked.** Five
  wrong passwords from anywhere locked an account for 30 minutes, so anyone
  who knew a user name could keep its owner out. One address now gets three
  wrong tries per user name inside the lock time (about half the configured
  limit) and is then asked to wait, whether the name exists or not, and its
  further tries are not counted against the account. The owner can still
  sign in from another address. The account lock stays: it now counts the
  wrong tries of all addresses inside the lock time, so it takes tries from
  at least two places. The address is the one the front proxy passes on
  (`X-Real-IP`); an installation whose proxy does not pass it sees every user
  as one address and should set that header. New table
  `login_source_failures` (address, hash of the user name, time).
- **Case lists show a role only what the vendor page shows it.** The Open
  Cases and Closed Cases lists and their counts (list tabs, sidebar,
  dashboard) showed procurement and legal users every case of every vendor,
  while the vendor page shows them only closed cases they opened or were
  assigned. The lists and counts now apply the same rule. Stakeholders,
  Cyber TPRM, auditors and administrators see what they saw before.
- **Restricted contracts: only a super administrator takes exceptional
  access.** Until now anyone who manages contracts, and any administrator,
  could take exceptional access to a contract they were not allowed to open.
  Now only a super administrator can, under their own name, with the same
  written reason, time limit, email to the owner and review by a second
  person. While an administrator acts as another user (impersonation), no
  restricted contract opens at all, not even one that user owns, and no
  exceptional access is offered. 3.1.0 only.
- **Deleting a contract: super administrators delete alone.** A super
  administrator can delete an active contract they can open at once, with a
  reason and the disclaimer; the permanent record names them and says the
  deletion was made by a super administrator. Every other administrator, and
  Legal, still need a second person. 3.1.0 only.
- **One account per email is now a database rule.** The checks added with this
  review run in the application. The database now refuses a second live
  account with the same email as well, so no write path can skip the rule.
  Departed accounts carry no email and do not count. If an installation
  still has two accounts sharing one address, the rule cannot be added: Admin
  > Users names those addresses, and the rule is added as soon as each account
  has its own.
- **Signed-in sessions now follow the account.** A session was checked against
  the account only at sign-in. A deactivated or removed user, or an
  administrator whose rights were taken away, kept working until the session
  timed out, and a password reset did not end other sessions. Every request
  now checks the account: the session ends when the account is deactivated or
  removed or its password changes (the session that changed the password
  stays), admin rights taken away stop on the next request, and a session
  lasts at most 12 hours (`auth.session_max_lifetime`). An API token stops
  working when its user is deactivated or removed.
- **A user can no longer change their own email address.** SAML sign-in
  matches accounts by email, emails were not unique, and the profile page let
  any user set any email, so a user could take the email of another account
  and be signed in as that person by the identity provider. The profile page
  now shows the email without a field and the server refuses a change;
  administrators change it under Admin > Users. One email belongs to one
  account on every path that writes it (Admin > Users, user import, SCIM), and
  a SAML sign-in whose email matches more than one account is refused.
- **Two-factor sign-in cannot be switched off from an open session alone.**
  Switching it off now needs the current password or a current authenticator
  code.
- **Completed and expired assessments are closed at every endpoint behind the
  vendor form.** The form page already refused them, but the save, clear,
  upload and submit endpoints accepted the link of a completed assessment
  from anyone: answers could be changed or wiped, files added, and a new
  submit gave access to the report with all answers. These endpoints now
  apply the page's rule (open and not expired, or an administrator or Cyber
  TPRM user correcting it). They also refuse answers to questions that are
  limited to internal roles when the caller does not hold such a role.
- **Assessment links are handed only to people who may send the assessment.**
  The tasks view, the vendor page, the assessments list and the fillable PDF
  and Excel exports gave the link (the key to the vendor form) to read-only
  roles, including for templates that only some groups may send. They no
  longer do. The exports also leave out questions and answers the viewer's
  role may not see, and a user request form is exported only for the roles
  that may read it.
- **Read-only roles are refused by the server, not only by the page.** An
  auditor could post the SRS list's re-tier, evaluation and scoring actions
  and the fourth-party risk page's CVE waivers; the pages only hid the
  buttons. The contract-case handlers on the vendor list now accept contract
  cases only and only the assignees the page offers.
- **Two-factor sign-in: a new setup cannot replace the authenticator in use.**
  While two-factor sign-in is on, starting the setup again from an open
  session replaced the stored secret with a new one shown on the page. It is
  now refused: switch two-factor off first (password or current code).
- **Account lock: no hint for someone without the password, and no endless
  lock.** A wrong password on a locked account now gets the same answer as any
  wrong password (the lock is shown only with the right one), sign-in takes
  the same time for a name that does not exist, and after a lock ends the
  count starts again instead of locking on the first wrong try.
- **AWS evidence collector: requests go to AWS only.** The region of a monitor
  became part of the request host without a check, so a user who may edit
  monitors could make the server call another host and read part of its
  answer. Region, bucket and service names are now checked before any request.
- **Redirects stay on this site.** The redirect helper accepted an address
  that only began like the configured base URL, and the embedded sign-in
  accepted a return path a browser reads as another host. Both now accept
  local pages and the exact base URL only.
- **CLM: emails about a restricted contract go only to people on its access
  list (3.1.0 only).** With no active legal owner they went to the whole Legal
  group.
- **Smaller:** the vendor icon endpoint no longer marks its per-user answer as
  publicly cacheable, and the detailed summary endpoint no longer returns raw
  error text.
- **CLM: the signed copy of a restricted contract stays inside the contract
  module (3.1.0 only).** It was filed with the vendor's documents, which whole
  roles can read. A restricted contract is no longer filed there, and
  restricting a contract takes its filed copy back out (the signed PDF stays
  with the contract and can be filed again when the restriction is lifted).
- **CLM dashboard: another user's summary could be shown (fixed; reported
  privately).** The dashboard reused a stored summary for users it judged to
  see the same contracts. Users who reach contracts only through access lists
  could share one entry although their lists differed, so one of them could see
  another's vendor names and contract values (in force, by vendor, renewals,
  types). The summary is now calculated for each request under the signed-in
  user's access, nothing is stored, and older stored summaries are removed at
  upgrade. The page also refuses to show figures unless the request's
  contract-access context is the signed-in user's. Affected: 3.1.0 images
  published from 2026-12-21 02:22 UTC until 2026-12-22 01:52 UTC (23.5 hours;
  advisory FTPRM-2026-001 in `SECURITY-ADVISORIES.md`). 3.0.1 and 2.6.2 are
  not affected (their dashboard has no per-contract access lists). Update to
  the current `v3.1.0` image; no other action is needed.
- **Security policy:** a `SECURITY.md` at the root of the repository says which
  versions get security fixes, how to report a vulnerability privately, what
  response to expect, and which kinds of report are out of scope. There is no
  bug bounty.
- **Risk acceptances in the advisory report:** an advisory that has no fixed
  version can now carry a recorded, time-limited risk acceptance (at most 30
  days). It is published in the exception register of `docs/sbom/ADVISORIES.md`
  and shown in the review order. It is reporting only: it never changes the
  release decision and never covers an advisory once a fix exists. Five
  advisories rated Critical by NVD (Medium by the distribution, no fix
  published) are accepted until 2027-01-20.
- **The container no longer starts in privileged mode.** `docker-compose.yml`
  and the `docker run` example in the README asked for it, which gave the
  container every kernel capability and all host devices and turned off the
  default seccomp and AppArmor profiles. Nothing in the image needs that: it
  runs with Docker's default capabilities. On an existing installation, remove
  the `privileged: true` line from your `docker-compose.yml` (or `--privileged`
  from your `docker run` command) and recreate the container with
  `docker compose up -d`; the data stays in the volumes. The image itself did
  not change.
- **Clearer security evidence:** `docs/sbom/ADVISORIES.md` now opens with the
  exact image assessed, the release decision and what can be patched today. It
  counts package matches and unique CVEs separately, shows the distribution's
  severity and the NVD severity side by side, joins the CISA known-exploited
  catalog and FIRST EPSS scores, and lists who maintains each major component
  and until when. New files: `SECURITY-POLICY.md` (the release rules),
  `manifest.json` (checksums and data sources), `HISTORY.md` and `vex.json`.
  The enforced release rules are unchanged; the added checks are reported but
  do not block a release yet.
- **Database location is fixed.** The server's data directory is stated in the
  image configuration, and the container refuses to start, before creating
  anything, if the server would keep its data outside the database volume. A
  database created outside the volume would be lost when the container is
  recreated.
- **Collation is fixed.** The server and the `utf8mb4` default collation are
  pinned to `utf8mb4_general_ci`, so a table created without a named collation
  gets the same one on every server version. Existing tables are not changed.
- **New installs have no anonymous database account and no `test` database.**
- The stock `ubuntu` login user and the base image's unused service manager
  binary are removed from the image.

### Fixed

- **Contracts: smaller fixes.** A drafted clause on a topic the contract lacks
  gets a paragraph of its own. Party names are recognized when the vendor record
  and the contract name different companies. The signature form fills in the
  legal entity of the contract. A clause that overrides others no longer has a
  capital in mid-sentence. A refused signature shows its reason where the page
  opens. Contract links opened from web mail no longer lead to the sign-in page
  for someone who is signed in. Old drafts are not the next step while approval
  is pending, a review left running is shown on return, the signers fit their
  card, and the logo is readable on the vendor pages.
- **Contracts: a new clause is a paragraph of its own.** A clause drafted with
  the AI review's wording could end up inside an existing paragraph, although
  "Add it as a new clause" was chosen. It now goes in as its own tracked
  paragraph at the chosen place. Ready wording goes in as it reads, without an
  AI request.
- **Contracts: drafts left out stay in view.** A drafted clause that could not
  go in with the others disappeared from the list. It is now listed with the
  reason, and can be drafted again or taken off.
- **Contracts: tracked changes show in "Review in browser".** The read-only page
  hid them. Additions are underlined and deletions struck through.
- **Contract approvals hold when the vendor changes.** Where a rule asks for the
  approval, a new risk recorded for the vendor, or another vendor on the
  contract, means asking again.
- **Signed out during a long request.** The session ID could be renewed at the
  start of a long request, such as an AI review, and the page then used the old
  one. It is now renewed only when a page opens.
- **Contracts: drafts that did not show.** Edits drafted for a clause that was
  added to the contract earlier were saved but not listed. They now show.
- **Contracts: an owner who left.** Saving a contract's details no longer clears
  an owner whose account was switched off; they stay named until someone else
  is chosen.
- **Contracts: changes inside a tracked change.** Wording can be replaced where
  someone else has a tracked change, as in Word. It was refused before.
- **Contracts: several clauses at once.** One clause that cannot be placed no
  longer stops the others, a clause without AI wording uses the playbook's
  standard clause, and the AI review's wording is always drafted first.
- **Contract approvals hold when the terms change.** A contract whose value or
  type changed after a rule asked for approval needs a new approval, also when
  no rule fits the new terms. An older approval no longer counts after a newer
  request was withdrawn.
- **Imported contracts that belong together are activated together.** When one
  of them cannot be activated, none of that family is, and the page says so.
- **Agreements linked in a circle.** The terms card shows a conflict instead of
  an answer when parents or amendments point at each other.
- **Complete contract lists.** Renewals, the contract list, its CSV file and
  the list of approvals no longer stop at a fixed number of rows. The API for
  renewals has `limit` and `offset` and returns the true `total`.
- **Undoing a user import kept no FAIR analyses.** The analyses of the removed
  users were deleted with them. They now stay, with the administrator who undid
  the import as the author.
- **FAIR: every administrator can delete an analysis.** Members of the
  Administrators group and super admins could only delete their own. The result
  page of an analysis has a Delete button for its author and administrators,
  and the Draft filter under Reports also lists drafts that are older than a
  completed analysis of the same vendor.
- **CLM dashboard: steady order.** Vendors with equal contract value no longer
  change places in the list of the largest vendors.
- **Documents: "Expired on %s".** The document list and the vendor report showed
  this raw text for an expired contract or certification instead of "Expired".
- **Contracts: added clauses land above the signatures.** A clause added to a
  contract with a plain signature block ("Signatures", "Signature: ____") was
  placed after it.
- **Contracts: AI edits that only delete text.** An edit that removes a sentence
  was dropped without a word although the summary announced it.
- **Contracts: clauses after a restore.** Once an earlier version was restored,
  the vendor risk card still counted the clauses and the review of the versions
  left behind.
- **Former domains.** Changing the domains of a vendor now removes the hosts that
  were found for a domain it no longer has.
- **To-do list: overdue days.** In the evening an annual review could show one
  day too many, because the day was counted in UTC.
- **Outside scan: areas nobody saw counted as 50 out of 100.** A vendor whose
  hosts could not be seen got a low grade, or a green light from its email
  settings alone, and the grade went into FAIR. Unseen areas are now shown as
  not checked and are left out of the score.
- **Outside scan: green with an open critical vulnerability.** Enough passed
  checks could outweigh one. The light is now yellow at best until it is closed
  or waived.
- **FAIR: a certificate no longer answers for single controls.** It used to fill
  eleven other security answers of a new analysis. Renamed copies of one file
  now count as one certificate.
- **FAIR: no grade is assumed.** The assisted analysis took grade C when none
  was given. The form, the import and the assistant now take the grade of the
  vendor's own scores, and ask when there is none.
- **Loss scenarios: past dates.** A run for a past date could use answers that
  were changed after the questionnaire was completed. Replaced answers are now
  kept, and where an older one is gone the page says so.
- **Loss scenarios: switched-off ratings.** A score left by a rating source that
  is switched off no longer counts in new results.
- **Loss scenarios: evidence of each request.** Two requests with the same
  figures share one result; each now keeps its own evidence, and an approval
  names the one it was based on.
- **GRC drafts come back.** Policy, risk and control forms saved drafts but never
  offered them. Reopening the form now offers to restore or discard the draft.
- **A self-assessment no longer reads like an audit opinion.** The first section
  of the SOC 2 style report is the organization's own summary, without an
  auditor's opinion or an unfilled system name.
- **Contract review.** Editing instructions such as "In 2.2, replace ..." can no
  longer be inserted as contract wording. Standard clauses use the names the
  document gives the two parties. A signed contract no longer asks for a final
  review before signature.
- **Vendor claims leave agreements out.** The detailed summary no longer uses
  contracts and signature records as evidence for security claims, and tells
  stakeholders that the financial analysis is not shown to them.
- **Errors from Zscaler stay in the server log.** Users see a plain message.
- **An unknown address is always "not found",** also for files and folders.
- **Forms and labels.** Annual review sections stay in the form card. Audit
  forms, evidence checkboxes, the group window and insurance fields line up.
  The inline audit finding has a type. Cyber To-Do opens one form at a time.
- **Times and wording.** Activity log, lockdown, FAIR and document times use the
  application time zone. Schedules are in words. FAIR lists say whose analyses
  they hold, and only the author of an analysis is offered Edit.
- **User guide.** About 70 places now match the screens: assessment steps and
  buttons, Question Readiness and Requirement Coverage, Shadow SaaS actions,
  the procurement digest, sign-in limits and the Version page.
- **Auto-Fill from Certifications left most questions empty.** It read the
  first 4,000 characters of each document. It now reads up to 150 pages and
  100,000 characters per document, knows which answer opens a question, and
  keeps the good part of a flawed AI reply. Answers that a document implies but
  does not say are listed for the reviewer to check.
- **CSV files refused as an invalid type.** Files with quoted line breaks or
  rows of different length were taken for plain text.
- **Second try after a refused document.** On the Documents tab, a file that was
  refused made every further try fail with "Invalid request" until the page was
  reloaded.
- **Assessments.** Resend sends the email and refuses a completed assessment,
  the vendor's primary contact is no longer replaced, editing a completed
  assessment stays in edit mode and saves only changed answers, and "if yes"
  questions no longer show after a No.
- **Vendors.** Approving from any screen sets the review date, forcing a review
  is audited, a phone number without a country code keeps its area code, and
  the Subprocessors export contains the subprocessors.
- **Shadow SaaS.** File sharing and MFA are stored as Yes or No whatever the
  import file says. A CSV import refuses an unknown value and names the row.
- **FAIR: the AI raised the yearly loss.** It guessed how often a loss happens,
  mostly too high, and gave different figures for the same answers. Now the
  calculation alone sets every figure. Assisted Analysis explains the result
  and lists what to check. Its text can be added to the vendor risk notes,
  which the calculation does not read.
- **FAIR: expired certificates counted as valid.** An ISO 27001 certificate
  lowered the yearly loss by 45% whatever its expiry date. Now it counts up to
  that date only. One without a date does not count until someone checks it and
  ticks the box; the form says so.
- **FAIR: an unanswered record count was saved as 0.** The vendor could then be
  held at $1,000 a year. The $1,000 rule now needs three answered zeros, and
  the dashboard lists earlier results held at $1,000 to confirm.
- **FAIR: only the newest questionnaire was read.** A new certificate hid the
  answers of an older questionnaire. All completed ones count now, the newest
  answer first. The vendor lookup on the form read none of them, nor the
  certificates among the vendor's documents; it does now.
- **Rating source: mixed scales.** After switching to another source, old
  scores were measured on the new source's scale until each vendor was scored
  again. History, trends and the compliance report keep the scales apart.
- **FAIR: a vendor's insurance raised its risk.** The coverage limit was counted
  as a loss, twice over. It is now shown for comparison only. Answering Yes to
  the insurance question no longer fills in a limit of $500,000, and an unknown
  limit is no longer reported as a coverage gap.
- **FAIR: figures that belong together.** For Tier 2 and 3 vendors an AI-assisted
  result kept the rating and the suggested coverage from before the tier rule.
  Form, AI and import now share one calculation, the import counts the vendor's
  tier and scan results, and a yearly loss of exactly $1,000 is Very Low.
- **FAIR import: amounts.** "$50,000 per month" was read as 50 billion. A row
  with an unclear amount is now refused with the reason.
- **README: uploads without a virus scanner.** It said that files are let through
  by default. A new installation refuses them; an older one keeps its own
  `config.php`, so check `fail_open` there. Pinning a build by digest is
  described as well.
- **FAIR wording.** The README no longer speaks of Monte Carlo simulation: the
  figure is a point estimate. The suggested coverage is named as a rule of 3
  times the yearly loss.
- **FAIR calculator.** A vendor with many records could be held at a yearly
  loss of $1,000 when the business impact was empty. A note such as "No MFA at
  all" counted as having the control.
- **"Invalid CSRF token" with two pages open.** Opening a second page made the
  token of the first one useless, for example between the vendor score page and
  its executive summary.
- **Adding a subprocessor failed at times.** With a second page open, such as
  the vendor's questionnaire, the form only said "Failed to add subprocessor".
  Adding now works, a second try after a refusal works too, and the form says
  when a text is too long or the page has to be reloaded.
- **Pages waited for the AI.** While an AI answer was being written, every
  other page of the same user was blocked.
- **FAIR reports.** The totals no longer change with the status filter, columns
  sort by value, and filters without a match say so.
- **Email templates.** The editor keeps placeholders and brand colors, preview
  lines and the header text color are right, and the task digest lists its
  variables.
- **Contracts.** Changes made by your own side are worded as yours, AI
  instructions can no longer be inserted as contract text, and forms, buttons
  and footers are consistent.
- **GRC.** Framework reports count only their own risks, heat maps use the
  configured thresholds, restored assessments keep their status, a changed
  answer needs validation again, and owners whose account is off are no longer
  cleared on save.
- **Other fixes.** A mistyped address shows "Page Not Found" with a link home,
  breach alerts list the affected vendors, single sign-on settings refuse
  anything that is not a web address, long dialogs scroll, and a new
  installation has the sister domains column from the start.
- **An open GRC assessment rewrote answers by itself.** Every 60 seconds the
  page saved every answer that had a note, under the name of whoever had it
  open, and could log risks nobody had asked for. Only notes that were changed
  are saved now, and the server ignores a note that is already stored. Editing
  a note no longer logs a risk; a rating still does. Two notes typed right
  after each other are both saved, and a new rating no longer puts back an
  older note over a colleague's newer one. "Last assessed by" values that were
  already overwritten cannot be restored.
- **Built-in assessment templates could be deleted.** The Certificate of
  Insurance and CCPA templates could show a Delete button, and the server
  checked none of the built-in ones. All seven are now refused, by button and
  by request; they can still be edited, deactivated and duplicated.
- **Waiving a CVE deleted the finding.** One click on the 4th Party Risk page
  waived a CVE with no question, no reason and no audit entry, and removed the
  finding for good. Waiving now opens a dialog and needs a reason, and waiving
  and removing a waiver are both in the audit log. The finding stays stored and
  is only left out of scores, vendor pages and reports, so removing the waiver
  brings it back, also after a new scan. Mass waive keeps findings as well
  and needs a reason too.
  Findings deleted by an earlier waiver come back with the next scan after the
  waiver is removed.
- **Contract vendor search could link the wrong vendor.** Pressing Enter before
  the new results had loaded picked the vendor from the previous search. Enter
  now picks only a result for the text in the field.
- **Negative signals were counted too high after a waiver.** Open ports and CVE
  lines were counted as signals when a score was recalculated, which could also
  change the traffic light. The counts now match those of a scan.
- **Backup restore with another encryption key could damage a stored setting.**
  Restoring a backup from an installation with a different key moves every
  encrypted value to the new key. A value inside a JSON setting that happened to
  start with "/" (1 in 64) got a stray backslash, and the whole setting could no
  longer be read. If a setting was lost after such a restore, restore the backup
  again on this release.
- **Onboarding forms and questionnaires no longer lose an answer** given while
  another one is being saved. Answers are queued, a failed save is retried, and
  the check mark appears once the server has the answer.
- **DocuSign:** requests with signature fields were refused, because the page
  number was one too low.
- **Read the status now** reads DocuSign and Acrobat Sign at once, at most once a
  minute, and says so when it has to wait.
- **Signed PDFs** whose certificate comes from an intermediate authority are
  traced to their root. An unknown root is still shown as not trusted.
- **Audits:** a remediation plan can be added to a finding, and the PDF export
  is no longer blank.
- **Policy review reminders** are sent again.
- **Approve in the vendor list** is audited, sets the review date and runs the
  workflow rules, like the button on the vendor page.
- **Procurement users** can save their fields on the vendor page, including
  Procurement Onboarding, and see the values of the fields they cannot edit.
- **Hero** can be set up again: its tab under Admin > Shadow SaaS did not open.
  The Compliance Report, Print and Close buttons work as well, and Revoke on the
  Embed Tokens page asks first.
- **Cyber To-Do:** one count everywhere, overdue days count from the due date,
  notes and assignees stay with their own item, and certificates from a vendor's
  Documents tab appear.
- **Security scores:** one grade scale on every page. Vendors scored only by the
  built-in scanner show when they were last scored, and are no longer due for
  a new score forever.
- **Frameworks and dashboards:** a question counts once per framework, the
  header matches the cards, and expired evidence reads Expired everywhere.
- **Cyber Report:** question, domain and framework counts come from the data, and
  gaps list their frameworks.
- **Contract review:** editing instructions can no longer be inserted as contract
  wording, the document's own party names are used, and a tracked deletion
  inside pending text is no longer reported as an untracked change.
- **Contracts:** new signature fields no longer land on each other, a refused
  version says what is in the way, approval emails show the value, a comment
  version gets its own file name, an Acrobat Sign error shows Adobe's
  explanation, and finished contracts take no more edit access.
- **Procurement contracts:** the MSA filter works, and the days to expiry are the
  same in every list.
- **Assessment emails** name the assessment, and the person who asks for one is
  no longer stored as the vendor's primary contact.
- **Emails** have a readable logo and their own preview line.
- **Web firewall:** the browser icon is allowed, and the block list records the
  method of each request.
- **SQL Updates and Scheduler** show the real state of an update or job.
- **In-app guide:** the figures for questions, domains and frameworks are current,
  and the text matches the changes above, in all eight languages.
- Many smaller layout, wording and time zone corrections across the vendor,
  contract, risk register, profile and admin pages.
- **Documentation page:** the contents list no longer covers the text in
  windows narrower than about 1,400 pixels.
- **SCIM updates work with the web firewall on.** The firewall's method rule
  refused every PATCH request, so an identity provider that updates users or
  groups with SCIM PATCH got HTTP 403 on an installation with the firewall
  enabled, and changes such as a deactivation did not arrive. PATCH is now
  let through for `/scim/v2/Users/{id}` and `/scim/v2/Groups/{id}` only and
  stays refused everywhere else. The rule file is rewritten at container
  start, so an upgrade needs no further step.
- **Expiring Contracts: Assign, Close and Reopen work again.** The page used up
  its form token before these handlers ran, so each click came back with an
  access error and nothing changed. A contract with no case yet gets one when
  it is first assigned or closed.
- **Acrobat Sign sign-in:** CLM Settings has a new optional field for the
  account's sign-in address (for example `secure.na4.adobesign.com`, or the
  whole address pasted from the browser). Connect then opens Adobe's sign-in
  page on that host. Some Acrobat Sign applications are refused on the shared
  `secure.adobesign.com` with "client configuration is invalid". Only
  `secure.*` Acrobat Sign hosts are accepted; blank keeps the shared host.
  Coming back from Adobe's sign-in no longer asks you to log in to FairTPRM
  again (which also lost the sign-in): the strict session cookie is kept, and
  the return passes through a short page that reloads it from this site. When
  Adobe leaves out the API address, the one that goes with the sign-in address
  is used and the account's own address is then read from Acrobat Sign.
- **Contract headers and footers:** a Word file whose header or footer is
  stored in several parts (as LibreOffice 26 writes them) is read once, not
  once per part, and comparing it with an older stored version no longer
  reports a change that is not there.

## [3.0.1] - 2026-12-20

> `3.0.1` started from the final `2.6.2` code. It ships to the `v3.0.1` image
> tag and the `3.0.1` branch, and now receives security fixes only.

### Added
- **Notice letters (CLM):** on an executed contract, Legal drafts the formal
  non-renewal, termination or renegotiation letter from standard wording, edits
  it and downloads it as a PDF. The letter goes out one of three ways, and each
  records the notice: Legal emails it from the app (the PDF is kept as proof),
  Legal sends it by hand and records it, or Legal hands it to a Procurement
  user with a proposed email text. That user sends it from their own mailbox
  and records the recipient, date, time and method. Procurement can only
  complete a letter handed to them; they cannot draft, edit, email, take back,
  cancel or void. Ending notices offer to set the renewal decision to
  Terminate so the contract does not auto-renew. Letter text is stored
  encrypted, and every step is on the contract's activity log.
- **Contract approvals tied to a version:** the legal side can ask named
  colleagues to approve the newest version of a contract. Each approval is
  bound to that exact file by its SHA-256 and never carries over to a later
  version. Once approval has been asked for, the contract moves to Ready for
  signature only when every approver has approved the version being locked.
  A rejection needs a reason and holds until a new request is approved;
  withdrawing a request needs a reason and is written to the activity log.
  Approvers see the contracts waiting on them at the top of the contracts
  list and get an email. Contracts with no approval request work as before.
- **Software bill of materials:** `docs/sbom` holds the SBOM of the image in
  CycloneDX 1.6 and SPDX 2.3 (OS packages, PHP libraries, and the front-end
  libraries and fonts bundled in the webroot), with a reachability label on
  every component and the evidence for it. `ADVISORIES.md` in the same
  folder is the result of the advisory check for the release.
- **Settings home and breadcrumbs:** the admin page now opens on a settings
  home that lists every settings page by area (Platform, Identity and access,
  Vendor risk, Monitoring and integrations, Legal). Each settings page shows
  where it sits ("Settings > Area > Page"), and the admin menu is grouped by
  the same areas. The home, the menu, the gear links and the command palette
  all draw from one list. Old settings URLs keep working. Users who are not
  admins see only the settings pages they may open.
- **Bitsight, SecurityScorecard and Black Kite rating sources:** Admin > SRS
  has a tab for each. One rating source is active at a time (UpGuard by
  default); choosing another makes it the source of vendor security ratings
  and sets the score scale, grade thresholds and display name to that
  source's defaults. Each reads the rating, grade, category scores and finding
  counts from the customer's own account. By default only companies the
  account already monitors are scored: adding a company (which can use a
  license) and removing it again after scoring are separate switches, both off
  by default, each with a licensing disclaimer. Credentials are stored
  encrypted and never shown again. Each tab credits the vendor's trademarks
  and states that FairTPRM is not associated with that vendor. The clients
  were written against the vendors' public API documentation.
- **UpGuard un-monitor setting:** Admin > SRS > UpGuard has a new checkbox,
  off by default, that allows the integration to stop monitoring a vendor
  domain after reading its score. It carries a disclaimer that UpGuard may
  limit this depending on licensing.
- **No-association notices on integration pages:** the UpGuard, Grip and HERO
  settings pages now credit each company's trademarks and registered
  trademarks to their owner and state that FairTPRM is an independent product,
  not associated with, endorsed by or sponsored by that company.
- **Time of day on notices:** a notice sent to the other party can carry the
  time it was sent; it is required when a letter is recorded as sent.
- **Attachments and Reply-To over Microsoft 365 mail:** the Graph transport now
  carries attachments and a Reply-To address, as SMTP already did.

### Security
- **WAF engine built from the upstream release:** the ModSecurity Apache
  module is now compiled from the official 2.9.16 release (checksum pinned)
  in the image build, replacing the distribution package (2.9.7). Upstream
  2.9.16 closes 33 security advisories, most without CVE numbers, so package
  advisory feeds do not show them. Built without Lua; the Lua library is no
  longer in the image. The advisory check now fails when upstream publishes
  a newer 2.9.x release, and the module is listed in the SBOM.
- **Security evidence never older than 28 days:** when the SBOM or the
  advisory report is 29 or more days old, the image is rebuilt with current
  OS packages and both are regenerated and published.
- **Security review fixes (static analysis findings, validated one by one):**
  the findings that were real are fixed; none removes a feature.
  - **The web user can no longer become root inside the container.** The sudo
    rules that let the web server account write any content to the scheduler
    file and the WAF files are gone. A small root-owned helper now does those
    writes and refuses anything but what the application generates (jobs that
    run as the web user; the WAF directives the product uses). The container
    start script no longer runs application PHP as root, and restores saved WAF
    files through the same check. Containers upgraded in place keep working
    with the older image until they are recreated.
  - **Outbound requests:** one shared guard for favicon, breach evidence,
    timestamp authority and attack-surface fetches. It refuses loopback,
    link-local, shared (100.64.0.0/10) and private addresses in every written
    form (IPv4-mapped IPv6, integer, octal, hex), pins the checked address for
    the connection, and re-checks every redirect. Integration URLs set by an
    administrator may still point at a private host, as before, but not at
    loopback or cloud metadata addresses. Upgrade downloads follow https
    redirects only and each layer is checked against its digest.
  - **CSV exports:** every export neutralizes formula cells (also behind
    leading blanks and control characters) and doubles quotes, so a value can
    no longer split into a second, live formula cell. The activity log and WAF
    block log exports are now covered.
  - **Uploaded spreadsheets and documents:** unpacked size is capped per part
    and per file before reading, so a crafted archive cannot exhaust memory.
  - **PDF reports:** embedded PHP is switched off in the PDF renderer
    everywhere; headers, footers and page numbers are drawn by the application
    and look the same.
  - **Single sign-on:** a SAML assertion can be used once; a replayed response
    is refused and recorded. Sign-on started at the identity provider still
    works.
  - **Pages:** names are shown as text in the Assign To list; AI-written GRC
    report sections are cleaned before they are stored and shown; a contract's
    system-of-record link must be http or https.
  - **Permissions:** uploading, applying or deleting a SQL update needs a super administrator;
    applying is
    recorded in the audit log; a procurement-only user can no longer move a
    contract to another document type (the form never offered it).
  - **Libraries:** Bootstrap JavaScript 4.6.2 (was 4.1.3), select2 4.0.13 and
    Popper 1.16.1 in the theme bundle. The SBOM now names bundled libraries by
    their package name, so the advisory check sees them.
  - **Image:** built-in health check.
- **Version page explains the upgrade that applies security patches:**
  Admin > Version now says plainly that upgrading on the host (pull the new
  image, recreate the container) upgrades the application and applies the
  security patches to the operating system packages, and that the Upgrade
  button on the page does not: it replaces only the application files. "Show
  the upgrade steps" opens a dialog with the exact commands: find the
  install's compose folder, back up the database by hand first, set the
  image version, `docker compose pull`, `docker compose up -d`, check the
  container is healthy, remove the old image. It warns never to run
  `docker compose down -v`. The dialog stays open when you click outside
  it, so it can be read beside a terminal.
- **Warning on a container upgraded in place:** when the application files
  are newer than the image the container was started from, the Version page
  shows a warning with both build times and the packages the container
  runs. The image now records its build time outside the webroot for this.
- **Advisory check on every release:** a release now has to pass a check of
  every component against current advisories: nothing with a fixed version
  available, and no Critical or High advisory in a PHP or front-end library.
  An exception needs a written reason and an end date.
- **Composer removed from the image:** it is a build tool, nothing runs it
  in a running container, and the copy in the image (2.9.7) had six
  advisories (CVE-2026-45793, CVE-2026-84361, CVE-2026-59944, CVE-2026-59946,
  CVE-2026-59947, CVE-2026-59948).
- **Swiper 3.4.2 removed:** the slider library sat unused in the bundled
  script and carries GHSA-p3hc-fv2j-rp68 (prototype pollution). No page
  used it.
- **Email template editor replaced (TinyMCE removed):** the bundled
  TinyMCE 6.8.5 has five open advisories (GHSA-5359-pvf2-pw78,
  GHSA-q742-qvgc-gc2f, GHSA-v98h-vmpc-fpqv, GHSA-vg35-5wq7-3x7w,
  GHSA-mh5m-5hw4-5c69) that are fixed only in the 7.x line, which is not
  MIT licensed. Admin > Email now uses Jodit 4.22.3 (MIT, no known
  advisories), served from the app with nothing fetched from outside. The
  visual editor, Switch to Source Code and Preview work as before. A
  template comes back out of the editor exactly as it went in: the doctype,
  head and body tag are kept, and tokens that sit between table rows stay
  where they are. TinyMCE is deleted from the image, and from an install
  upgraded in place the first time an admin opens Admin > Version. The advisory check
  now passes with no exceptions.
- **Unused website template removed from the image:** demo pages and a
  second copy of every bundled script (about 31 MB). Apache already refused
  to serve it; now it is gone. The three default branding images stay.

### Changed
- **Appearance defaults to Match system:** a user who has not chosen an
  appearance in Profile now follows the device setting (dark on a dark
  device, light on a light one) instead of always light. Light, Dark and
  Match system can still be chosen in Profile > Appearance, and a choice of
  Light is now stored so it holds on a dark device. Users who had picked
  Light before this change were stored the same way as users who never
  chose, so they follow the device until they pick Light again. Pages shown
  before sign-in stay light.
- **UpGuard monitoring is kept by default:** until now a vendor domain that
  the integration started monitoring to read a score was un-monitored again
  straight away. It now stays monitored unless the new un-monitor setting is
  turned on. Installs that rely on score pulls without monitoring must turn the
  setting on after upgrading. Domains that were already monitored are never
  un-monitored, as before.
- **Version 3.0.1:** the image is tagged `v3.0.1`, and the app, API docs and
  user guide report 3.0.1. The schema file is now `sql_updates/v3.0.1.sql`. It
  holds the complete schema, so the in-app upgrader brings a 2.6.1 or 2.6.2
  install fully up to date in one step. It is safe to run again.
- **Sidebar code layout:** the left menu (`includes/sidebar_nav.php`) is now a
  short outline. Its setup, the stakeholder menu, the TPRM and GRC modules, the
  utility links and its script live in `includes/sidebar/`. No behavior change.
- **File size pass finished:** the last oversized files are split: the AI queue
  job, the vendor tasks view, the contact field helpers (VAT moved out), the
  detailed summary and FAIR enrichment endpoints, the Administration layout
  styles and the SCIM handler. Only two catalog data files remain over the
  limit. No behavior change.

## [2.6.2] - 2026-06-28

> **Security fixes only.** `2.6.2` was the stable release before `3.0.1`. It
> ships to the `v2.6.2` image tag and the `2.6.2` branch, and now receives
> security fixes only.

### Security

- **API v2 vendor updates honor field hiding.** `PUT /vendors/{id}` returned
  the full vendor record, including onboarding fields hidden from the token's
  user (which `GET` already blanked), and let that user write them. Hidden
  fields are now refused on write and blanked in the response. Values must be
  strings, numbers or null, a contact email must be valid, and the domain is
  normalized as it is in the UI.
- **API token settings validated.** The token page now accepts only known
  modules, and refuses an expiry date it cannot read instead of saving the
  token with no expiry. A token must act as an active user, and only a super
  admin can create a token for, or move a token to, another admin account.
- **Lockdown enforcement now blocks.** In enforcing mode the Lockdown
  allowlist never denied a request: its deny rule tested a variable that was
  not set, which matches nothing. The deny rule now counts the variable, the
  allow rules match the request file name, the built-in safe paths are written
  from code on every rule write and container start (so upgraded containers
  with older stored rules keep working), and the rule file is validated before
  Apache uses it, falling back to the previous file. Checked against six weeks
  of real request paths and the full test suite under enforcement.
- **Upgrader registry host locked.** The in-app upgrader previously accepted a `docker_registry_host` POST parameter outside the CSRF-protected block, letting a threat actor inject an attacker-controlled registry into an admin's session. The registry host is now hard-locked to `dockerregistry.fairtprm.com` in code and cannot be changed through the UI. Any value previously stored in the session is cleared on page load. Registry credentials are now saved only inside the CSRF-protected form action.

### Added
- **COI expiry reminders.** A new daily job (COI Expiry Reminders, on the Scheduler page) watches vendors whose open or in-force contract requires insurance. 30 days before their certificate of insurance expires, the vendor is automatically sent the COI form for a renewed certificate (unless one is already out) and the COI recipients are emailed; if it expires with no newer certificate, the recipients are emailed again. Each step happens once per certificate and is logged in each contract's activity. Who receives these emails is set on **Legal > CLM Settings**: members of chosen roles and/or email addresses (the contracts' legal owners when nothing is chosen). Role members only hear about contracts they can open; addresses outside the app get the email without contract names or links.
- **Certificates of insurance (COI).** A new **Certificate of Insurance (COI)** form that Legal (and admins / Cyber TPRM) send to a vendor: the vendor uploads their certificate and enters the insurer, policy dates and limits for cyber, general, professional (E&O) and umbrella liability. The returned certificate is filed in the vendor's Documents as a Contract of type "Certificate of Insurance". Each contract has a new **Insurance** card where Legal sets the minimum cover the contract requires and can ask the vendor for a COI in one click; the card shows the vendor's latest certificate and flags gaps (no certificate, expired, expiring soon, a coverage missing or below the minimum), and contracts with gaps appear in the CLM dashboard's Needs attention list. When AI is configured, it reads the certificate as a cross-check: differences from what the vendor typed are shown and the lower limit counts. New FAIR analyses take the vendor's cyber cover from a current COI instead of a placeholder amount.
- **Signing authorities (CLM).** A new Signing Authorities role, available only while the CLM module is on (switching CLM off deactivates it). When sending a contract for signature, Legal can pick a signing authority for our side: their name, email and title come from their account. They get an email pointing to **Pending Signatures**, a new sidebar entry with a count of contracts waiting for them. There they keep one stored signature (typed, drawn or uploaded, stored encrypted) and sign in the app after opening the document, confirming with their password (and authenticator code, if they use one). Five wrong passwords lock that request and Legal is told. Signing order, the document fingerprint, consent and the final seal work exactly as for emailed signers; a signing authority never gets an emailed signing link, and only the person Legal assigned can see or sign the contract.
- **Legal sees vendors' FAIR assessments and security score details.** To weigh risk in contract negotiations, Legal can now open the FAIR Assessment tab on a vendor's page, open each analysis (read-only: no Edit or PDF unless they wrote it; each read is recorded in the audit log), and open the vendor's Security Score Details page in the same read-only view stakeholders get (no rescans, waivers, exclusions or edits). Analyses not tied to an onboarded vendor stay with their author. Procurement-only users are unchanged.

- **Notices sent to the other party.** The renewal card on a signed contract now records each non-renewal,
  termination or renegotiation notice: when it went out, how (email, certified mail, courier, portal, by hand),
  to whom, and optional proof (PDF, image or saved email, virus scanned and stored encrypted). Each notice is
  marked on time or late against the notice deadline in force when it was sent, so an auto-renewal does not
  change the answer later. The card and the CLM dashboard warn when a contract set to terminate has no notice on
  record, and when a notice ending the contract is on record but the contract is still set to auto-renew. Legal
  records and voids notices (with a reason, the record is kept); Procurement can see them and download the proof.
  Every step is logged on the contract.
- **One expiration date for Legal and Procurement.** A signed contract filed with the vendor now follows the
  contract's term: when Legal edits the expiration date or the contract auto-renews, the filed copy's date
  changes too, logged on the contract. The CLM dashboard shows where the two still disagree (a stale filed copy,
  a terminated contract whose filed copy is still active, or a contract the vendor also has filed by hand), and
  Legal can bring stale copies in line with one button. The procurement expiry reminder no longer repeats the
  CLM renewal alerts for a filed copy of an executed contract.
- **Search anything with / or Ctrl+K.** A command palette opens from anywhere (or the new Search
  button under the logo) and jumps to any page in your sidebar, with recent pages first and full
  keyboard control. It only ever lists what your own sidebar shows you, including on pages with their
  own menu such as Admin and Profile. Admins also find every settings page in it.
- **Settings gear in the sidebar for admins.** Vendor risk, monitoring, legal and account sections show
  a small gear that opens that area's settings (workflow rules, SRS, CLM settings and so on).
- **CLM execution evidence.** Every executed contract now records how it was executed and how far
  that can be trusted: signed in FairTPRM (verified), a copy signed elsewhere (verified when its digital
  signature checks out, attested for wet ink or scans, or accepted over a failed check with the reason),
  or an exception. Moving a contract to Executed by hand now needs a reason of at least 20 characters and
  is recorded as an exception that a second legal user must review; the person who recorded it cannot.
  The contract page shows the assurance next to the status and in a new Execution evidence card, and API
  v2 contract responses include `execution` (source and assurance). Existing executed contracts are
  backfilled from their signature records; any without one are marked unknown rather than given
  evidence they do not have.
- **CLM final review.** Legal can run a final AI review of a contract's
  newest version before it goes out for agreement or signature. It lists
  unresolved changes, comments, placeholders and drafting notes, checks every
  playbook clause (reusing the version's AI review when the playbook has not
  changed), flags clauses that got worse since the last review, and finds
  amounts, periods, dates, defined terms, cross-references and party names
  that do not match between the body and its exhibits. Every quote is checked
  against the document. The result is a ranked send-back list with a ready or
  not ready verdict, and each item can be turned into tracked-change edits
  with Draft the edits. The status, portal and agreement forms warn when a
  version has no passing final review; a new CLM setting makes one required
  before Ready for Signature, with a reason recorded in the activity log to
  continue without it. Four standard clauses were added to the playbook:
  security incident cost reimbursement, exit and data export, subprocessor
  objection, and termination for convenience.
- **CLM runbooks.** The contract page now shows step-by-step runbooks
  when the vendor or the contract calls for them, each with a button that
  puts the required language into the newest version as tracked changes:
  - **CCPA** (vendor in scope): the vendor's role from its onboarding
    answers; service provider terms covering every element the CCPA
    regulations require, plus third-party terms (advertising, tags, own use,
    opt-out signals), data source and data broker terms (Delete Act
    registration and deletion platform), and high-risk processing terms
    (consumers under 16, automated decisions) when the answers call for them;
    the vendor's CCPA questionnaire and open gaps; a review of the newest
    version.
  - **Quantum-safe encryption** (vendor handles sensitive data): a clause
    requiring hybrid post-quantum TLS (ML-KEM, FIPS 203) for sensitive data
    in transit, ML-KEM / ML-DSA / SLH-DSA for files and signatures, AES-256
    at rest, a dated migration off RSA and elliptic-curve cryptography by the
    end of 2030, and 72-business-hour notice of a broken algorithm; plus a
    check of whether the vendor's server agrees to a quantum-safe key
    exchange, recorded in the contract log.
  - **Auto-renewal pricing** (contract renews automatically): renewals at
    the same price; any pricing change needs a written amendment signed by
    both parties; the notice period on record.
  The clauses are ordinary playbook clauses, so legal can edit their
  wording, fallback and red line.
- **Dark mode.** Profile > Appearance offers Light (the default), Dark,
  or Match system (follows the device setting). Dark pages are drawn dark
  from the first frame: the app's own styles are turned into dark
  counterparts (same hues, light text on dark surfaces, brand and status
  colors kept), inline colors and charts follow, icons are drawn light, and
  printing still produces a light page. Users who keep Light see no change.
- **CLM contract dashboard.** Legal > Contract dashboard gives legal,
  procurement and sourcing one view of the portfolio: open, in-force and
  awaiting-signature counts, value in force (one currency at a time, others
  counted, never added together), renewals and notices due, and average days
  to signature; charts of the pipeline by status, expirations and notice
  deadlines over the next 12 months, value expiring by month, average days in
  each stage (from the activity log, so bottlenecks show), contracts signed per
  month, value by vendor, contracts by type, renewal decisions, and the
  playbook clauses most often missing or deviating in the latest AI reviews;
  and a needs-attention list (undecided notice deadlines and expirations
  within 30 days, contracts stuck in review, negotiation, approval or
  signature for more than 30 days). Charts use a colorblind-safe palette,
  every chart has a table view, and clicking a bar opens the matching
  contracts. The contract list gains status and type filters and a CSV export
  (spreadsheet formulas neutralized, each export audited). The numbers are
  reused for up to 15 minutes and recomputed as soon as any contract, its
  activity or its reviews change. Playbook gaps show only while AI review is
  on.
- **Contracts API for ERP and procurement systems.** New REST endpoints in
  API v2: `GET /contracts` (filters by status, type, renewal type, vendor,
  ERP supplier ID, external reference, expiration and text; `updated_since`
  for change-only polling, stable ordering and paging), `GET
  /contracts/renewals`, `GET /contracts/{id}` (renewal terms, parent and
  child agreements, latest version), `POST /contracts` (idempotent by the
  unique `external_ref`, 409 with the existing ID) and `PATCH
  /contracts/{id}`. A token needs the new CLM module (the existing "TPRM +
  GRC" grant does not include it) and its user a CLM role; writes need a
  read-write token and follow the same rules as the pages (details lock once
  legal review starts, renewal terms stay editable, status and owners cannot
  be set through the API), and every write is in the contract's activity
  log. Bodies are JSON objects up to 64 KB; unknown fields are refused.
  Vendors gain a unique `erp_supplier_id` (set with `PUT /vendors/{id}`,
  filter `GET /vendors?erp_supplier_id=`) and `GET /vendors` accepts
  `updated_since`. The OpenAPI document and Postman collection list it all.
- **CLM renewals and expiry alerts.** Every contract now carries its renewal
  terms (fixed term, renews automatically with a renewal term, or evergreen),
  a notice period and the notice deadline worked out from it, a procurement
  owner and the ERP or procurement system's reference. A daily job (CLM
  Renewals, 06:15) emails the legal owner, procurement owner and requester,
  plus the legal and procurement groups, as each signed contract's notice
  deadline and expiration come within the alert days (120, 90, 60, 30, 14, 7
  and 1 by default), once per milestone. At expiration an auto-renewing
  contract rolls to its next term unless the decision is to terminate, and a
  fixed-term contract is marked expired; both are written to the contract's
  activity log. A new Renewals tab lists signed contracts by their next key
  date with color-coded countdowns, and the contract page has a Renewal card
  with the key dates, a renew / renegotiate / terminate decision (who and
  when kept) and the related agreements (an amendment, SOW or side letter
  under its parent agreement; loops refused). Procurement sets the renewal
  terms while it can edit the contract; once legal review starts, procurement
  keeps its owner field and the ERP reference current and legal changes the
  renewal type, term, notice period and parent. Procurement may record renew
  or renegotiate; terminate, and changing a decision legal recorded, are
  legal's, and only legal's renew decision stops the notice alerts. Alerts go only to people who still have a CLM role,
  and an alert that could not be delivered is retried the next day. Terms that
  lapsed before the upgrade are left on the Renewals tab for review rather
  than expired or renewed in bulk. Alert days, groups and the default
  renewal term are set in Legal > CLM Settings. New contract type: side
  letter. The existing procurement contract expiry reminders are unchanged.
- **CLM default playbook: security attestation.** A new clause, active by
  default for every contract type except NDAs and order forms, required for
  vendors given our personal, sensitive personal, confidential or financial
  reporting (SOX) data: the vendor provides a current SOC 2 Type 2 report
  and ISO/IEC 27001 certificate covering the services each year (with a
  bridge letter for a gap), tells us within 10 business days if either lapses
  and fixes exceptions on a dated plan; in lieu of them, it fully and
  accurately completes our cyber security assessment within 30 business days
  of each request, at least annually.
- **CLM default playbook: security inquiry response and security contact.**
  Two new clauses, active by default for every contract type except NDAs
  and order forms, and required for vendors that hold our data or reach our
  network (personal or confidential data, hosting, remote access, critical,
  Tier 1, a breach alert or a weak security rating). "Security inquiry
  response (RFI)": the vendor answers our security inquiries completely
  within 72 business hours, with a service credit of 5% of the monthly fees
  for each business day late (capped at 50% per inquiry) and a right to
  terminate after 10 business days of silence or three missed deadlines in a
  year. "Security contact and threat disclosure": the vendor names its CISO
  or another senior security contact, tells us of any change within 5
  business days, confirms it every year, gives it within 1 business day when
  we report a credible threat, and receives our findings without
  retaliation. Both carry standard clause language for "Add to document".
  Added once on upgrade; a customized or deleted clause is left alone.
- **CLM: internal review in SharePoint by hand.** When Word for the web is
  not connected, legal can still review a version in SharePoint: "Download
  for SharePoint" gives a copy with Track Changes switched on, and "Upload
  the reviewed copy" saves the file brought back from SharePoint as a new
  internal version based on the version it came from (comment visibility
  carried over, logged). When Word for the web is connected, the same steps
  are offered as an alternative.
- **CLM: "Draft the edits for me".** The AI review's suggested language is
  often an instruction ("replace the second sentence of para. 25 ..., and
  conform para. 68"). A new button on each AI review clause and on the
  Vendor risk card's "Add to document" turns the suggestion (as legal edited
  it) into exact edits of the newest Word version, on every paragraph the
  change touches, including other paragraphs that must match. Each edit is
  checked against the document text; the draft opens in Ask AI with the
  edits ticked and their new wording editable, and Apply makes one new
  version with all of them as tracked changes. Edits whose text is not in
  the document, or that are instructions themselves, cannot be applied.
- **CLM: edit and insert the AI review's suggested language.** Each clause
  the AI review suggests language for now has an editable box and an
  "Insert into vN" button (legal, newest Word version). For a clause the
  review found in the contract, the default replaces it from the start of
  the quoted sentence (a clause number or heading before it stays); for a
  missing clause, the language is added as a new clause with its playbook
  title. Either way it goes in as a tracked change by the lawyer in a new
  internal version, with an optional shared Word comment or internal note,
  and is logged (including whether the wording was edited). The clause and
  the text replaced always come from the stored review, never from the
  form; a quote that matches more than one paragraph is refused.

- **CLM signature field designer.** On a contract that is Ready for
  Signature, legal opens "Place signature fields", sees the pages of the PDF
  that will be signed, and drags Signature, Initials, Name, Title, Date
  signed, Company and Email fields onto them for each signer (signers are
  numbered as in the send form, each in its own color). Fields can be moved,
  resized from the corner, nudged with the arrow keys and removed. The
  layout is saved with the version and logged, and the send step uses the
  same PDF it was placed on, so each signature, name and date lands in its
  box (drawn on a transparent background, so a signature line under it
  stays visible). Signature tags already in the document still work and are
  shown in the designer. Page images are for legal only and are not cached;
  the layout cannot change while a signature request is open.

- **CLM vendor risk on each contract.** A "Vendor risk" card (our side only,
  never on the vendor portal) lists what our records say about the vendor:
  AI use, personal and sensitive data, CCPA scope, hosting, remote and source
  code access, criticality, tier, a weak security rating, open breach alerts
  and a high-risk privacy review. Each playbook clause can say which of these
  make it required ("Required when the vendor..."), and the card shows the
  required protections against the latest AI review: missing, weaker than
  the playbook, not checked yet, or covered, with what to include. The AI
  review is told which clauses this vendor's risk makes required. Breach
  alert titles and free-text answers are never sent to the AI. Two starter
  clauses are added once: AI and automated processing, and service levels
  and continuity.
- **CLM "Add to document".** Legal can add a missing protection to the
  newest Word version as a tracked change the vendor can accept, reject or
  comment on in Word. Each playbook clause can carry standard clause
  language written to protect us; {Customer} and {Supplier} become the
  document's own names for the parties. Choose the standard clause or the AI
  review's suggestion, where it goes (before the signature block by default),
  an optional "Notwithstanding anything to the contrary" lead-in, and an
  optional comment from the web form, as a Word comment the vendor sees or an
  internal note. "Add all" adds every protection not yet in the document.
  Each addition makes a new internal version and is logged.
- **CLM: edit in Word for the web (Microsoft 365).** Legal can send a Word
  version to a SharePoint library, edit and comment on it with colleagues in
  Word for the web, check who changed it, and bring it back as a new internal
  version based on the one sent (the usual upload checks run on it, and
  comments made there stay internal until shared). Vendors never see
  SharePoint and keep using the vendor portal; download and re-upload still
  work as before. Admins set it up under Contracts > CLM Settings (new):
  Microsoft Graph app-only sign-in with a certificate or client secret
  (stored encrypted, never shown again), limited by Sites.Selected to one
  site, with setup steps for the Microsoft 365 administrator. Requests go
  only to Microsoft's sign-in, Graph and SharePoint hosts over HTTPS.
- **CLM vendor portal: Show link.** A working portal link can be shown again
  (for example to send it another way after the email went out). The link
  token is kept encrypted; showing it is logged. Links made before this
  release cannot be shown again: create a new one.
- **Vendor domains are cleaned up as they are entered.** `https://acme.com/`
  or `https://www.acme.com/index.html` become `acme.com` in vendor
  onboarding, the assessments page, the onboarding import, Shadow SaaS
  requests and the assessment form.

- **Contract Lifecycle Management (CLM).** With the CLM module on (Admin >
  Features), Legal > Contracts tracks each agreement from intake to signature:
  - **Contracts and versions.** Contract types include MSA, Professional
    Services Agreement (PSA), SOW, Order Form, DPA, NDA, BAA, amendment,
    renewal and license. Every uploaded Word or PDF file is kept as a version
    with its SHA-256; any earlier version can be restored as a new one.
    Counterparty and vendor fields have type-ahead.
  - **Word compare and tracked changes.** A new Word version is compared with
    the one it was based on and shown as tracked changes, also as a redlined
    PDF. Each change can be accepted, rejected, or answered with proposed new
    language; changes the other party made without tracking them are found and
    can be put back as tracked changes.
  - **Round trip with the other party.** "Download for the other party" gives a
    stamped copy; when it comes back, it is matched to the version that was
    sent. Comments can be shared or internal only, and internal comments are
    left out of anything the other party receives.
  - **AI review and chat** (when the AI platform and CLM AI review are on).
    Review against the contract playbook, a contract chat for questions such
    as whether AI use is allowed or what the liability caps cover, and
    suggested plain legal language shown before and after, applied as tracked
    changes. Contract text is sent in pieces sized for the model, and content
    in the document is treated as data, not instructions.
  - **Vendor portal.** Legal sends the other party a secure link; each browser
    session needs a one-time code sent by email. The other party can download
    the shared version, upload a revised one, comment, and mark a version as
    agreed. Legal is emailed about portal activity and sees an "Agreed by the
    other party" banner with a one-click "Prepare for signature".
  - **Built-in e-signature.** Signers are identified by an emailed one-time
    code, consent to electronic records, open the document and sign, in
    order or all at once. Each signer types, draws or uploads a signature,
    which is placed at the document's own signature spots (signature, name,
    title and date tags, including common Adobe Sign and Dropbox Sign tag
    styles); signers with no spot get a signature page. Legal sees the spots
    before sending and can choose who signs each one. The executed copy is
    digitally sealed (with an optional RFC 3161 timestamp) and carries the
    exact file signed and each signer's consent record.
  - **Certificate of Completion.** Attached to the executed agreement or issued
    as a separate sealed document that names the agreement by its SHA-256. A
    default in Admin > Features, changeable per contract until it is executed.
  - **Signed elsewhere.** A contract signed with DocuSign, Adobe Acrobat Sign,
    Dropbox Sign, PandaDoc, on paper or otherwise can be recorded with its
    executed PDF, kept byte for byte. Digital signatures in the PDF are checked
    (integrity, whole-document coverage, certificate chain, timestamp) and a
    DocuSign envelope ID is read; services that always sign digitally must
    pass, or Legal records an override reason.
  - **Filed with the vendor.** Executed contracts are added to the vendor's
    Documents tab automatically; the vendor document upload offers the new
    contract types.
  - Every step is recorded in the contract's activity log and the audit log.

- **Admin > Features.** Optional modules an administrator turns on or off:
  **CCPA Module** and **Contract Lifecycle Management (CLM)**, both off by
  default. A module that is off hides its pages, templates and questions, and
  its templates cannot be sent by anyone (workflows and scheduled actions
  included). Data is kept while a module is off. Every change is audited.
- **CCPA module.** California Consumer Privacy Act support for third-party
  risk:
  - A **California Privacy (CCPA)** section on the Vendor Onboarding Request:
    five yes/no scoping questions (personal information of California
    residents, tracking or own use of our data, sensitive personal
    information, data sourcing or brokering, minors or automated significant
    decisions), each with help and examples.
  - The answers flag the vendor **in CCPA scope** with a high or standard risk
    tier and a provisional role (service provider/contractor, third party,
    data source). The legal group is emailed when a vendor comes into scope;
    the questionnaire is sent manually.
  - A **California Privacy (CCPA)** card on the vendor record. Administrators
    and Cyber TPRM can set the status by hand with a required reason; a manual
    status is never overwritten by the answers. Audited with old and new
    values. The vendor list gains a **CCPA only** filter and a CCPA badge.
  - A **CCPA Vendor Privacy Assessment** questionnaire (60 questions in 10
    sections) based on the statute and the regulations effective January 1,
    2026: role and data, contract terms, consumer requests, tracking and
    opt-outs, subprocessors, security and breach notice, retention, audit and
    risk-assessment cooperation, automated decisions, deidentified data, and
    data brokers. Questions follow the vendor's role, follow-ups appear only
    when relevant, and each has a **?** with plain-language help, examples and
    the legal citation.
  - **Legal > CCPA Vendors**: in-scope vendors with risk, likely role, how the
    flag was set, questionnaire status and open gaps.
- **Legal group.** A new system ACL group with procurement's permissions plus
  `assessment.send_assigned`, the right to send the assessments assigned to
  it to any vendor.
- **Per-template send rights.** An assessment template can list the groups
  allowed to send it (Admin > Assessment Templates). Administrators and Cyber
  TPRM can always send; templates with no groups keep the previous behavior.
- **Assessment gaps.** Questions can carry an internal gap rule (compliant
  answers, "blank is a gap", severity, reviewer guidance). The assessment view
  lists the gaps of visible questions; administrators, Cyber TPRM and legal
  record a decision (open, remediating, risk accepted, resolved, not
  applicable) with a note, and administrators and Cyber TPRM can add a gap to
  the vendor's Action Plan. Respondents never see gap rules.
- **Smarter assessment forms.** A condition can match any of several answers,
  and a question is hidden when the question it depends on is hidden. Help
  text is shown behind a **?** button next to each question (keyboard
  accessible, Escape closes it). The fillable PDF and Excel exports follow the
  same rules.
- **Assessment PDF report.** **Download PDF** on the assessment view prints
  every answered, visible question with the attestation (name, title, email,
  phone, IP address, time and the exact statement accepted); the staff copy
  adds the gaps. Respondents can save a copy while the form is open and for 30
  minutes after submitting.
- **Template attestation statement.** A template can add its own statement to
  the attestation; the exact text accepted is stored with the submission.

- **Shadow SaaS app notes.** Each app's details (Applications and New tabs)
  now have a **Notes** button that opens a review log for that app, for
  example why it was approved or where communication with its users stands.
  Notes are append-only, show who wrote them and when, and are audited.
  Administrators and Cyber TPRM can add notes; auditors can read them. The
  modal does not close on a click outside it, and Escape closes it only when
  nothing is typed, so a half-written note is not lost.
- **Build date on Admin > Version.** The installed version now shows the
  date and time its image was built, in smaller text under the version
  number. The build writes it to `includes/build-info.php`, which reveals
  nothing over the web, and an in-app upgrade carries the new date.
- **Copy link and Email on a vendor's Assessments tab.** Every open
  assessment on the vendor page now has **Copy link** (to send the link by
  hand, for example in a Teams chat) and **Email** (send or resend it to any
  address). Each card also shows when and to whom it was last emailed, or why
  it was not.

- **Vendor score history in the REST API.** New read-only
  `GET /api/v2/vendors/score-history` lets open-ctem work out each vendor's
  combined security score percentage as of any date (for example, the
  average score of tier 1 vendors at each quarter end). For every vendor the
  token may see (same scoping as `GET /vendors`, ordered by id), it returns
  every UpGuard, Shodan and custom score from `since` on, plus the last one
  before `since`, oldest first. UpGuard and Shodan rows count only when the
  score is above 0. Each vendor also gets a `current` block (stored scores,
  `combined_pct` and `grade`, the same numbers the vendor page shows).
  Top-level fields are `upguard_max_score`, `timezone`, `total`, `limit` and
  `offset`. Query: `since` (YYYY-MM-DD, default January 1 of last year),
  `tier` (1-3), `limit` (1-200, default 100), `offset`. A bad value gets a
  400 that names the parameter. Each list is capped at 1000 rows (newest
  kept) and marked `"truncated": true` when cut. Documented in the API v2
  (Swagger) reference.
- **Custom score history.** The custom score used to keep only its current
  value, and its changes reached only the audit log, which is purged after
  `log_retention_days`. New table `vendor_custom_score_history` records every
  set and clear from the SRS details page, in the same transaction as the
  change, with who made it. A save that does not change the value adds no
  row. On upgrade the table is backfilled once from the custom score entries
  still in the audit log. A vendor whose current custom score is not covered
  by that history gets its current value as of the upgrade.

- **Control test attestations from open-ctem.** People test a control in
  open-ctem and record what was tested, who tested it, the expected result,
  the outcome, pass or fail, and why it failed. open-ctem sends each one to
  `POST /api/v2/grc/controls/{id}/tests` with its read/write token. The
  endpoint is idempotent by (`source`, `external_ref`): a repeat updates the
  same test (200) instead of adding another (201). A read-only token gets 403
  and an unknown or inactive control gets 404. Every field is validated
  (400 names the field). `failure_reason` is required on a fail and dropped
  on a pass. Unknown fields are ignored. A repeat from another integration
  user, or naming another control, gets 409. The control's `next_test_due`
  follows its newest test. Its `last_tested_at` and `effectiveness` (pass =
  effective, fail = ineffective) follow whichever is newer, that test or the
  latest run of a monitor covering the control: newest event wins, and a
  monitor run never overwrites a test recorded for a later time. No other
  control field changes. Each test is also stored as evidence
  (`control_test` / `attestation`, collected at the test time) linked to the
  control, so audits and evidence packages include it. Only the newest
  test's evidence stays current; older ones are marked superseded and stay
  linked. Test evidence cannot be deleted, or unlinked from its control, in
  FairTPRM (open-ctem owns it). This is checked on the server, not just by
  hiding the buttons. Every write is audit-logged with the token user, the tester, the
  control, the result and the `external_ref`.
  `GET /api/v2/grc/controls/{id}/tests` lists a control's tests, newest
  first (`limit` up to 100, `offset`). `GET /grc/controls` and
  `/grc/controls/{id}` now include `tests_count` and `last_test`, and return
  `next_test_due` as `YYYY-MM-DD`. `tested_at` is stored in the application
  time zone like every other time FairTPRM writes, and the API returns it as
  ISO 8601 UTC (`...Z`). The control
  page in GRC has a Tests section: a table of tests with a Pass/Fail chip,
  labeled "From open-ctem" and read-only, plus the next test due date, shown
  in red as Overdue once it has passed. The controls list shows each
  control's last test result and next due date. New table
  `grc_control_tests`. An older, unused table of the same name is renamed to
  `grc_control_tests_legacy`, never dropped.

- **REST API v2: Shadow SaaS and Shadow AI app inventory.** `GET /api/v2/shadow-saas/apps`
  returns each app's name, domain, category, user count, risk score, source
  (Grip, HERO, CSV, manual), status, Grip sanction tag and AI depth. `ai=1`
  limits it to AI apps, read the same way as the Shadow SaaS pages. Paged
  (`limit` up to 1000, `offset`, `total`), with `updated_since`. No owners,
  contacts or user rosters. Needs TPRM module access, and the token's user must
  be a super admin or an administrator, cyber_tprm or auditor, the same people
  who can open the Shadow SaaS pages. open-ctem uses it for its Shadow SaaS and
  Shadow AI control checks.
- **REST API v2: read-only GRC assessment results.** `GET /api/v2/grc/assessments`
  lists the unified (CSF maturity) assessments with overall FairScore,
  compliance percentage and progress (answered, validated and average maturity),
  and accepts `updated_since`. `GET /api/v2/grc/assessments/{id}` adds
  per-domain scores against maturity targets, per-framework compliance and the
  gaps (non-conforming and partial questions). Scores and statuses only: the
  encrypted report PDF, assessor notes, remediation text and who answered what
  are never returned. Needs GRC module access and a token user who can open
  the assessment pages (admin, cyber_grc, auditor or GRC contributor).
  open-ctem's GRC page shows these results.
- **REST API v2: review updates on any risk.** `PUT /api/v2/grc/risks/{id}/review`
  changes only `status`, `review_date` and `treatment_plan`, on any risk,
  including ones people created, so a connected tool (open-ctem's GRC page) can
  record a review. It needs a read_write token whose user may edit risks in
  FairTPRM (admin or cyber_grc) and `acting_user`, the person who made the
  change in that tool. The audit log keeps who, the token, and the before and
  after values of what changed. Likelihood, impact, treatment, category, owner
  and controls remain editable only in FairTPRM.
- **open-ctem integration (continuous exposure evidence).** A new Admin >
  Integrations > open-ctem page connects FairTPRM to an open-ctem instance in
  four steps: CTEM URL and API token (stored encrypted, never shown again;
  optional on-prem mode for a private LAN address and an optional custom CA
  certificate), Test connection (reads the CTEM check catalog), pin the
  evidence-signing key after comparing its SHA-256 fingerprint, and Quick
  setup, which creates one continuous monitor per CTEM check (EDR coverage, KEV
  remediation, vulnerability SLA, exposed criticals, attack paths, asset
  inventory, stale AD computers, dormant accounts, password policy, privileged
  accounts, identity threat alerts, shadow AI/SaaS, host hardening, risk
  exceptions, monitoring health). Each run stores the result, creates automated
  evidence with the check version and thresholds, and updates every mapped
  control across all frameworks. The page also lists what open-ctem needs to
  read FairTPRM (API base URL and token scopes).
  - A CTEM check never reports Pass on data it cannot vouch for: a transport
    error, non-200, redirect, malformed body, result for a different check, a
    measurement older than 26 hours (`max_age_hours` in the collector config)
    or CTEM's own error all record Error, which never marks a control
    effective.
  - Outbound requests to the admin-supplied URL are https only, never follow
    redirects or use a proxy, verify TLS, time out, cap the response size, and
    refuse loopback, link-local/cloud-metadata, CGNAT, multicast and reserved
    addresses (private LAN only in on-prem mode). The vetted address is pinned
    for the connection so a second DNS answer cannot redirect it.
  - **Signed report evidence.** A monitor can attach the full report behind
    its check (CSV or JSON) as encrypted evidence linked to the same controls.
    **Collect from CTEM** on an audit evidence request or a control evidence
    request does the same and marks the request Provided for a person to accept
    or reject. **Build open-ctem evidence package** on an audit stores the
    signed daily history for the planned window as an evidence-package
    artifact, downloadable from the audit. Every report and history must carry
    a valid Ed25519 signature from a pinned key; unsigned or mismatched bodies
    are refused, nothing is stored, and the reason is shown. The SHA-256,
    signature and key id are kept with the evidence, the evidence page shows
    them, and a download is refused if the stored file no longer matches its
    SHA-256.

- **REST API v2: GRC sync and risk write-back.** List endpoints for frameworks,
  controls, evidence, risks, monitors, audits and policies accept
  `updated_since` (ISO 8601) for incremental sync. Evidence adds `offset`,
  `total` and linked `control_ids`; risks add `limit`/`offset`, `total`, the
  owner's display name and `control_id_list`; controls include their mapped
  requirement refs per framework; monitors list `check_type`,
  `collector_class`, `control_ids` and last result without collector config or
  credentials. New `POST /grc/risks` and `PUT /grc/risks/{id}` let an
  integration (source `open_ctem`) record accepted vulnerability risk and
  CTEM-identified risks: write token required, every enum and date validated,
  idempotent by `external_ref` so repeated syncs update instead of
  duplicating. After creation only title, description, treatment plan, status
  and review date can change through the API; likelihood, impact, treatment,
  category, owner and controls stay with people. An integration can only
  update risks its own API user created; any other risk answers 404. Every
  API write is audit-logged.

- **Iframe embed tokens.** Super admins can create signed embed tokens under Admin &rarr; Integrations &rarr; Embed Tokens. Each token generates a bootstrap URL (`/embed-auth.php?token=...&return=/`) that intranet portals such as Assembly can use as an iframe src. The embed session uses a separate cookie (`tprm_embed`) with `SameSite=None; Secure` so browsers accept it in cross-site iframes. The main app's `SameSite=Strict` session cookie is unchanged. The embed URL is shown exactly once at creation; tokens can be revoked at any time from the same admin page.

- **In-app documentation expanded and search improved.** All 8 language versions
  now cover 7 additional features: dashboard module selection, Shadow SaaS request
  method, assessment respondent, send assessment to stakeholder, AI usage and cost
  limits, Shadow SaaS privacy alerts, and the super-admin account tier. The
  documentation search bar is now sticky (stays visible while scrolling) and also
  appears in the right-hand sidebar TOC; both boxes stay in sync. Search now uses
  word-level stemmed matching so queries like "configuring maturity" find sections
  containing "configurable maturity model". The PDF download clears any active
  search filter before printing so all sections are included.

- **In-app documentation updated.** All 8 language versions of the documentation
  now cover the configurable maturity models, customizable risk scoring, workflow
  rules, and alternate stakeholders features. A full-page keyword search bar was
  added to the documentation page, allowing instant filtering of all sections with
  match highlighting and a one-click clear.

- **Configurable maturity models (SSE-CMM / CMMI).** Admin > Risk Scoring now
  includes a Maturity Model Settings section. When enabled, administrators can
  choose between a 4-level and 5-level scale, rename each level label, and apply
  a one-click SSE-CMM preset (Performed Informally / Planned and Tracked /
  Well Defined / Quantitatively Controlled / Continuously Improving). The default
  4-level behavior (Initial / Developing / Defined / Managed) is completely
  unchanged when the feature is off. All GRC pages - the assessment maturity
  picker, FairScore summaries, framework maturity bars, and assessment PDF
  reports - reflect the configured scale automatically.

- **Customizable risk scoring.** Admin > Risk Scoring (new section under
  Configuration) lets administrators set the thresholds, display labels, and
  colors for each risk band (Critical / High / Medium / Low), rename all five
  likelihood levels and five consequence/impact levels, and relabel the seven
  risk categories. Changes take effect immediately across the Risk Register,
  FairScore heatmap, and risk creation forms — no restart required. All values
  are validated server-side and stored in `app_config`; a Reset to Defaults
  button reverts everything in one click.

- **Workflow rules: automatic assessments after onboarding, "Always" rules,
  several targets, assessment chains.** Admin > Workflow Rules gains a
  Trigger: "When an assessment template is completed" (as before) or "When a
  vendor is approved". An approval rule fires once per vendor when its
  onboarding is approved (from the vendor page or the procurement status
  update) and assigns every assessment it lists, e.g. two audits by default.
  A completion rule's Condition can now be "Always" (every completion) as well
  as "Only when a question equals a value". A rule can create several
  assessments at once (tick one or more targets). Assessments a rule creates
  run their own rules when they are completed, so rules chain one assessment
  to the next; a rule never re-creates a template already in that chain, so
  two rules pointing at each other cannot loop, and a rule never fires twice
  for the same assessment and target. The server re-checks every value: the
  trigger and condition are allowlisted, templates must be active, the
  question must belong to the source template, and a template can never be
  its own target. Existing rules keep working unchanged. Schema:
  `assessment_workflow_rules` gains `trigger_event` and `target_template_ids`;
  `source_template_id`, `question_id` and `condition_value` become nullable.

- **Posture Management role (Grip).** While the Grip Shadow SaaS integration
  is enabled, Admin > Users > Groups offers a new Posture Management group.
  Ticking it opens a picker of the connected SaaS tenants (the SSPM
  integrations Grip reports posture checks for, e.g. an Okta tenant or a
  Microsoft 365 tenant), and the administrator ticks the ones the user may see.
  A member sees Shadow SaaS > Posture Management and ITDR for those tenants
  only: the score, the tenant and domain cards, the check list, a check's live
  findings and the ITDR threats are all computed from their tenants, and a
  check of any other tenant returns 404. Other Shadow SaaS pages stay closed,
  and a user whose only group is Posture Management lands on the posture page
  after login. Grip threats carry no tenant id, so a threat counts for a
  tenant only when exactly one connected tenant comes from the same product
  (an AzureAD threat for the one Microsoft 365 tenant). A threat that could
  belong to more than one tenant is hidden from members. Tenant keys posted by
  the form are checked against the connected tenants, grants are cleared when
  the user leaves the group, and every change is audited. With Grip disabled
  the group is hidden and existing memberships are left untouched. Schema: new
  `posture_management` system group and
  `shadow_saas_posture_tenant_access` table.

- **Posture waiver requests.** A Posture Management member can select
  findings of their own tenants' checks and request a waiver, with a
  justification and an optional expiry. A request is not a waiver: it has no
  effect on the score or the check's status until an administrator or Cyber
  TPRM user approves it. Approvers see the requests on the Posture Management
  overview and as a badge on the sidebar link, and approve or reject each one,
  optionally with a note. Approval first checks that Grip still reports the
  finding and that the expiry is still valid. It then creates the waiver as
  the approver and records who requested it. A request for a finding Grip no
  longer reports is closed. Members can withdraw their own pending requests
  and see each request's outcome and note. Schema: new
  `shadow_saas_posture_waiver_requests` table.
  Waiver requests are emailed. Each new request goes to the addresses entered
  in Admin > Email > Shadow SaaS > Waiver request recipients (for example a
  shared mailbox), or, when that box is empty, to every approver who sees all
  tenants (administrators, and Cyber TPRM or Auditor users holding the approve
  permission). Each decision goes back to the requester. The emails name the
  check and tenant and link to it, but never the finding itself, since
  findings can identify people. A Send posture waiver emails switch on the
  same tab turns them off (on by default), and both templates (Posture Waiver
  Requested, Posture Waiver Decided) can be edited there.

- **Posture Management permissions in ACL Group Management.** A new Posture
  Management (Grip) section lists three permissions: view Posture Management
  and ITDR for granted tenants, request waivers, and approve waiver requests.
  The pages check these permissions, not group names, so a custom group given
  "view" gets the tenant picker in Admin > Users and the same tenant-scoped
  access. The Posture Management group has view and request, Administrator and
  Cyber TPRM have all three, and Auditor has view.

- **Posture Management dashboard module.** With Grip enabled, the dashboard
  shows a Posture Management card with the posture score, the number of
  failing checks and connected tenants, and either the waiver requests waiting
  for review (for approvers) or the failing high-severity checks. Members see
  the figures for their own tenants only. The module can be picked in Profile
  > Dashboard Modules.

- **Documentation: Posture Management Role.** The Documentation page has a
  new Posture Management Role (Grip) section, in all eight languages, and the
  role is listed under User Roles & Permissions, What's New, and both tables
  of contents. It covers what members see, granting tenant access, waiver
  requests and approvals, the emails, the permissions and the dashboard card.
  The Portuguese and Ukrainian names for the Posture Management screens now
  match the existing menu wording.

- **Alternate stakeholders.** A vendor can now have any number of alternate
  stakeholders beside its one stakeholder, as backups (for example while the
  stakeholder is on vacation). They are managed from the vendor page
  (Alternates button, type-ahead user search) by the same people who can
  reassign the stakeholder. On the vendors they are linked to, an alternate can
  see and do what the stakeholder can: the vendor page and its edits, notes and
  cases, SRS details, assessments and their links, the annual review and its
  reminders, and the REST API. An alternate cannot take the vendor over: they
  cannot reassign the stakeholder, hand the role off in the annual review, or
  add or remove alternates. New Assessment lists the vendor's alternates as
  checkboxes, unchecked by default; each one ticked gets their own copy of the
  assessment email with the same For the Stakeholder banner the stakeholder
  gets (or is CC'd when the note is empty). The stakeholder copy works as
  before. The Fourth-Party Risk bulk send has the same option, also off by
  default. The server only sends to users who are alternates of that vendor at
  send time, whatever ids the form posts. Every send records the alternate
  deliveries in the audit log. Schema: `vendor_onboarding_stakeholders.role`
  gains `alternate`.
  The vendor onboarding CSV export adds `Stakeholders` and `Alternate
  Stakeholders` columns (usernames, separated by semicolons). The CSV import
  accepts an `alternate_stakeholder_usernames` column in the same format. It
  only adds: listed active users with no link to the vendor become alternates
  (each add is audited), unknown or inactive usernames are reported, users
  already linked are left as they are, and a blank cell changes nothing.

- **AI cost estimator for every AI platform.** The AI Usage, Cost and Monthly
  Limit card on Admin > API Integration now has a rates row for each platform
  (OpenWebUI, LibreChat, Custom, Anthropic, OpenAI), saved together, so rates
  can be set and compared before switching platforms. OpenWebUI and LibreChat
  get a "model priced" field like Custom's (a LibreChat agent id or an
  OpenWebUI alias has no list price; name the model behind it). A new Cost
  estimator table prices this month's tokens on every platform's model and
  rates: month to date, projected month end, and average per call. The list
  price table adds current OpenAI models (GPT-5, GPT-4.1, o3, o4-mini families),
  and model ids with `anthropic/`, `openai/` or `openai.` prefixes now match it.
  The card shows even while AI is disabled.
- **Assessment and AI events in the Activity Log.** New audit actions:
  `assessment_sent` (every path: create, manual send, Fourth-Party Risk bulk,
  scheduled action, workflow rule, the cron's initial send),
  `assessment_send_failed`, `assessment_reminder_sent`, `assessment_answered`
  (respondent name, title and email, the address it was sent to, questions
  answered) and `ai_applied` (feature, report, vendor, platform, model, input,
  output and total tokens, cost, outcome) for AI run by a signed-in user or
  queued from a report (FAIR analysis, detailed summary, SRS summary,
  assessment autofill, contract pricing, GRC audit report). Queued AI jobs are
  attributed to the user who queued them; scheduled background AI stays in the
  usage log only. The Activity Log has a Summary column (vendor, assessment,
  sent to, answered by, report, tokens, cost) that is also in the CSV export.

- **Send Assessment to the vendor's stakeholder.** The Create Assessment form
  (Vendor Assessments, and a vendor's Send Assessment button) and the
  Fourth-Party Risk bulk Assign Assessment modal have an "Also send to the
  stakeholder" option, ticked by default, with a "For the Stakeholder" text box.
  With text, the stakeholder (the vendor's assigned stakeholder, else its
  creator) gets the same assessment email with that text as a banner on top;
  the vendor contact never sees it. With the box empty, the stakeholder is only
  CC'd on the vendor's email. The default text names the vendor and the contact
  email the assessment went to (`{vendor_name}` / `{vendor_contact_email}`,
  filled per vendor in bulk sends) and is editable in Admin > Email >
  Stakeholder.
- **Shadow SaaS requests handled in FairTPRM.** Admin > Shadow SaaS has a
  Shadow SaaS Request Method: Grip (Grip's own justification, as before, only
  while Grip is enabled) or FairTPRM. With FairTPRM, Shadow SaaS > Requests (and
  the Grip Users page, and "Ask the users how they use it" in an app's details)
  emails each app user a personal link offering one button per configured
  choice, by default Personal Use and Business Use. Personal Use opens a form
  from the new "User Request" template category (default "Shadow SaaS - Personal
  Use": what the app is used for, what data goes into it, whether the company
  pays and how much). It ends with an attestation (first name, last name, a
  configurable "I attest" statement) that records the IP address, browser and
  time; the email is the address the request was sent to and cannot be changed.
  Business Use opens the onboarding form on a draft vendor owned by the sender,
  and on submit the app moves from Shadow SaaS into onboarding review. Email
  Settings > Shadow SaaS sets the reviewers notified on submission, the choices
  and the form each opens, the link expiry and the attestation text, with two
  new editable templates (the request, and "request submitted"). Requests
  awaiting review show as a bubble on Shadow SaaS > Requests in the navigation
  and as a SaaS Requests card on the dashboard. Only a hash of each link token
  is stored, and the link never changes anything on GET, so mail scanners
  cannot start a form. The request list filters by Awaiting review, Waiting on
  user, Approved, Denied, Closed (cancelled or expired) and All, and a whole row
  opens its request. Either decision can be reversed (a denied request
  approved, an approved one denied) with a required reason; the earlier
  decision stays in the audit log. Administrators can delete a request, which
  removes its link and a Personal Use form with its attestation (a Business Use
  vendor stays in onboarding); the audit log keeps a snapshot. A Personal Use
  review offers Approve and onboard, and an approved request without a vendor
  has an Onboard button: both create a draft vendor owned by the reviewer,
  take the app out of Shadow SaaS, and open the onboarding form.
- **Questionnaire respondent for a vendor.** A vendor's Custom Data tab has a
  Questionnaire Respondent name and email with a "use as the default recipient
  for this vendor's assessments" checkbox. Assessments sent to the respondent
  greet them by their own name. When ticked, new assessments for the vendor
  go to that address instead of the primary contact: the New Assessment form,
  assessments sent from Action Plans, and follow-up assessments triggered by
  another assessment. The Custom Data tab now shows for every vendor so the
  field is always there. Changes are audited.

- **Privacy risk increase alerts, by email.** Admin > Email has a new
  Shadow SaaS tab: enable the alert, enter recipients as a comma-separated
  list, and choose to alert on any rise or only on rises to High. After each
  review run, one digest email lists every vendor whose privacy or file-sharing
  rating went up, with the quoted evidence and a link to Shadow SaaS. A first
  rating never alerts, so the first full pass does not flood inboxes. The
  email's subject and look are an editable template like the other tabs, with
  reset to default and a test send.
- **AI privacy ratings as Grip labels.** With Grip write-back on, apps are
  labeled "FairTPRM: Privacy High / Medium / Low" and "FairTPRM: File Sharing
  High / Medium / Low" from the review. Labels change when a rating changes,
  Unknown ratings get none, and other labels are never touched. A switch on the
  Grip settings turns just these labels off.
- **Opened Shadow SaaS rows stay in place.** Opening a row (Applications and
  New) scrolls it so the row and its details are on screen, and after an
  action reloads the page the row you had open opens again where it was.
- **Review privacy now, for the vendors you pick.** Shadow SaaS (Applications
  and New) has a Review Privacy Now action for selected rows, and a vendor's
  SaaS Data tab has a Review privacy now button, including for vendors never
  reviewed. Requests (up to 25 at a time) run in the background straight away,
  re-read the policy even if it has not changed, and show "Review queued"
  until the result lands. Administrators and Cyber TPRM only; audited.
- **Privacy results as Risk Types.** The Shadow SaaS Risk Type filter offers
  Privacy: High / Medium / Low and File Sharing: High / Medium / Low, the Risk
  Type column lists them, and searching "Privacy: High" or "file sharing" finds
  them. They are computed from the review, not stored in the Risk Type field.
- **Waive a failing compliance control.** On Compliance Posture, a failing
  control can be waived with a written compensating control (for example a
  DLP gateway that already blocks card numbers and SSNs) and an optional
  expiry of up to three years. A waived control shows as Waived with its
  justification, offers no Add to Risk Register, and its checks leave that
  framework's score. Waivers can be revoked; both are audited. Administrators
  and Cyber TPRM.
- **AI vendor privacy and file-sharing review.** A new "Use AI" setting on
  Admin > Shadow SaaS > Grip (available when an AI platform is enabled) reads
  each vendor's own privacy policy and terms and rates two risks. Privacy risk
  covers whether the vendor trains AI on customer data, claims a broad license
  to it, sells or shares it for advertising, or keeps it indefinitely. Sharing
  risk covers whether employees can upload files and whether those files are
  processed by AI or can be shared outside the company. Every Shadow SaaS app
  is reviewed, including Tolerated and Unsanctioned ones, and so is every
  onboarded vendor. Findings only count when the quoted sentence is found on
  the vendor's own page; Grip's privacy answers fill gaps, and file-feature
  answers from the AI's product knowledge are labeled as such. Ratings come
  from fixed rules, not from the AI. Results show as Privacy and Sharing badges
  on Shadow SaaS rows, with the quotes and links in the row details and on the
  vendor's SaaS Data tab. Vendors are re-checked every 30 days (configurable);
  when the policy text has not changed the AI step is skipped, so ongoing cost
  follows policy changes rather than vendor count. Policies are found from
  Grip's links and the vendor's own site, so it works on Amazon Bedrock, which
  has no web search; AI web search is an optional extra on platforms that
  support it. The Shadow SaaS File Sharing field is filled from the review
  unless a person set it.
- **AI usage, cost and monthly limit.** Every AI call in the platform is now
  logged with its feature, model, tokens and cost. Admin > API Integration
  takes your provider's rates (per 1M input and output tokens and per 1,000
  web searches; blank uses the model's list price) and shows usage by feature,
  by month and by day, with a month-end projection. A monthly limit can be set
  in US dollars or tokens: when it is reached, all AI stops until the month
  resets. Background AI jobs can also pause at the warning level (default 80%)
  to keep the rest for people using AI.

- **Pick a vendor's subprocessor from Shadow SaaS.** In a vendor's
  Subprocessors tab, the Add Subprocessor search now also lists Shadow SaaS
  apps that are not onboarded (for example one you tolerate because only a
  vendor uses it), each with its status (Pending, Tolerated or Dismissed,
  Unsanctioned). Picking one fills the name and domain. Shown to
  administrators and Cyber TPRM. The link then shows on both sides: the
  subprocessor card carries a "Shadow SaaS: <status>" badge that opens the
  entry, and the Shadow SaaS row (Applications and New) carries a
  Subprocessor badge and lists, in its details, the vendors it is a
  subprocessor of. Matching is by domain, or by exact name when the
  subprocessor has no domain.
- **Shadow SaaS sorts by Avg Score.** The Avg Score column header now sorts
  the whole list (across pages) by the same score the column shows, with
  unscored apps last in either direction.
- **Waive Grip posture findings and ITDR threats, with a required
  justification.** Administrators and Cyber TPRM can waive selected findings
  of a posture check, or an ITDR threat, by writing why it is accepted (at
  least 10 characters) and optionally setting an expiry (default one year, at
  most three). Waived findings show the justification, who waived them and
  when, and can be revoked. A failing check whose current findings are all
  waived shows as Waived: it leaves the Fail list and the posture score (like
  Grip's own Excluded) and no longer fails its Compliance Posture controls.
  Coverage is re-checked against Grip's live findings after every change and
  on every sync, so a new finding on a waived check makes it fail again, and
  an expired waiver stops applying on its own. Waived threats show as waived
  and leave the exposed-identity counts. Every waive and revoke is audited;
  auditors see waivers but cannot change them. Waivers are kept in FairTPRM
  because Grip's public API has no exclusion write.
- **Newly detected Grip apps reach Shadow SaaS within minutes.** A new
  "Grip New-App Discovery" job (every 15 minutes by default) reads Grip's
  "New Unmanaged App / AI App Detected" alerts and adds any app the mirror
  does not hold yet, so a new AI tool no longer waits for the nightly
  rehydration. It costs a couple of API calls per run, never overlaps a full
  sync, and is enabled and scheduled under Admin > Shadow SaaS > Grip, next to
  the rehydration schedule.
- **AI apps are flagged across Shadow SaaS.** An "AI" badge marks every app
  whose Grip AI depth (or the "AI: ..." part of its risk type) is anything
  other than "No AI", on the Applications list and the New tab, and a new AI
  filter shows apps that use AI or those that do not. Grip's AI depth level
  and description are stored on each Shadow SaaS row (backfilled from the
  Grip mirror on upgrade) and shown in the row details.
- **Shadow SaaS New tab rows open the full details.** Clicking an app on the
  New tab opens the same details panel as the Applications list (scores,
  breach history, MFA, usage, AI, users link); onboarded vendors link to the
  vendor record.
- **Grip breach history, MFA enforcement and personal/work usage on Shadow
  SaaS.** The Grip sync now stores each app's breach history, whether the app
  actually enforces MFA for your users (Enabled, Not Enabled, Partial,
  Unknown) and how it is used (work, or mixed personal and work). Shadow SaaS
  shows "Personal + work" and "No MFA" / "MFA partial" badges, adds MFA
  (Grip) and Usage (Grip) filters, and lists the breach history (date, types,
  source link) in the row details. "Breaches in 3 years" is now filled from
  Grip, so the onboarding PII/PHI justification uses Grip's record.
- **Grip justification requests.** Admins and Cyber TPRM can select users on
  an app's Grip users page and ask them, by Email, Slack or Microsoft Teams,
  why they use the app. Each request and its status (Sent, Received,
  Responded, Canceled, Reminded) is shown per user and refreshed on every
  sync. User ids are re-checked against the app's roster on the server, at
  most 50 users go per request, auditors stay read-only, the user email is
  encrypted at rest, and a send is never retried after a timeout so nobody is
  messaged twice.
- **TPRM status written back to Grip (opt-in).** With "Write TPRM status back
  to Grip" turned on under Admin > Shadow SaaS > Grip, FairTPRM labels Grip
  apps "FairTPRM: Onboarded" plus "FairTPRM: Tier N" for onboarded vendors,
  and "FairTPRM: Tolerated", "FairTPRM: Denied" or "FairTPRM: Under Review"
  for Shadow SaaS decisions, and sets each onboarded vendor's relationship
  manager as the app's Grip primary contact. Changes push immediately on
  Shadow SaaS actions and are reconciled on every sync (only differences are
  written, at most 300 writes per run), so tier and relationship manager edits
  made anywhere reach Grip. Only labels starting with "FairTPRM: " are ever
  touched. The admin tab lists vendors whose relationship manager could not be
  set and why (not an email or FairTPRM user, or not a Grip user).
- **Deny marks the app Unsanctioned in Grip.** Deny now updates Grip like
  Dismiss and Restore do, and the sync brings a denied app back to Pending
  when someone in Grip moves it to Sanctioned, Under Review or New.
- **Grip alerts use the v2 API.** The sync reads `/v2/alerts` (falling back to
  v1 when a tenant lacks it) and stores the alert name, the Policy Center
  policy that raised it, the plain-text mitigation, the identity involved
  (encrypted at rest) and last-used time. Grip breach alerts now include the
  recommended action and policy number, and the Shadow SaaS New tab shows the
  mitigation on hover.
- **Grip API reference refreshed, with a standards-compliant OpenAPI 3.0 JSON
  and links to your tenant's own docs.** Admin > Shadow SaaS > Grip now offers
  an OpenAPI 3.0.3 JSON (view and download) alongside the OpenAPI 3.1 YAML and
  the Postman v2.1 collection, all regenerated from a Grip tenant's live
  specification (59 paths, adding SaaS access removal, non-communication
  justification and AI Agents). Grip's live spec fails OpenAPI validation
  because its pagination response headers omit `schema`; the bundled files
  correct that and pass `openapi-spec-validator` and Postman's v2.1 schema.
  The bundled description now documents the short-page pagination behavior
  correctly. When a tenant is configured, the page also links that tenant's
  Swagger UI (`/public/docs`) and live spec (`/public/openapi.json`). The
  bundled files stay admin-only through `reference-doc.php` and contain only
  the `tenant` placeholder host.
- **Shadow SaaS status and Grip sanction state stay in sync.** With Grip
  connected, Dismiss and Dismiss Selected mark Grip apps Tolerated in Grip,
  and Restore marks them Under Review so they return to Pending to be denied
  or onboarded. Each Grip write happens only when the local status actually
  changed; a Grip failure shows as a warning, never undoes the local change,
  and is audited (`shadow_saas_grip_sanction`). In the other direction, the
  Grip sync files apps Grip tags Tolerated under Dismissed, and a dismissed
  app whose Grip state moves off Tolerated (Sanctioned, Unsanctioned, Under
  Review) comes back out of Dismissed. Dismissed apps whose Grip state has not
  changed are left alone.
- **Shadow SaaS uses Grip's wording when Grip is connected.** The Dismissed
  card, status filter and badge read "Tolerated", and the row and bulk buttons
  and their confirmations read "Tolerate", in all eight languages. The stored
  status and the `?status=dismissed` link are unchanged, and nothing changes
  when Grip is not connected.
- **Onboarding a Grip app from Shadow SaaS now marks it Sanctioned in Grip.**
  Onboard Selected and the Allow button call Grip's
  `POST /saas/{id}/sanction_status` with `new_sanction_state=Sanctioned` for
  every onboarded row that came from Grip, with a comment naming the FairTPRM
  vendor and the user. The vendor is already onboarded by then, so a Grip
  failure (for example a read-only API token) shows as a warning and never
  undoes the onboarding. Every attempt is written to the audit log
  (`shadow_saas_grip_sanction`), and the onboard confirmation mentions the Grip
  update when Grip is connected.
- **"Sanctioned in Grip, not in TPRM" view on Shadow SaaS.** Apps the business
  has already sanctioned in Grip but never onboarded as vendors are a TPRM
  visibility gap. The page now has a stat tile counting them (excluding apps
  that match an active vendor), a "Grip sanction" filter for any Grip sanction
  tag, and a "Grip: Sanctioned" badge on those rows so they can be selected
  and onboarded. Grip's sanction tag is stored on `shadow_saas.grip_sanction_tag`
  during every sync, backfilled from the Grip mirror on upgrade, and included
  in the CSV export.
- **Shadow SaaS > Posture > Compliance Posture, with Add to Risk Register.**
  Grip's posture checks rolled up by the compliance frameworks they map to
  (NIST CSF 1.1 / 2.0, NIST 800-53, ISO 27001:2022, SOC 2, CIS v8, HITRUST,
  CMMC, GDPR, HIPAA, PCI, SOX and more). Each framework card shows the share of
  evaluated controls passing and counts of failing, passing and not-evaluated
  controls; a control fails when any mapped check fails. Opening a framework
  lists its controls, failing first, with the checks behind each and links into
  Posture Management. Failing controls have an "Add to Risk Register" button
  (administrators and Cyber GRC only, re-checked on the server along with the
  control still failing) that creates a compliance risk: likelihood and impact
  from the worst failing check's severity, description and treatment plan from
  the checks' risk text and fix steps, and links to any internal controls
  mapped to the matching FairTPRM framework requirement. A control that
  already has an open risk shows its RSK link instead of the button.
- **Shadow SaaS > AI Security > AI Dashboard.** A one-page AI risk summary:
  AI apps (total, by AI depth, training on customer data, not onboarded, total
  users), AI agents (total, awaiting review, high risk, internet-connected,
  by sanction state), the most used and most recently discovered AI apps, and
  recent "New Unmanaged AI App" alerts, each linking to the filtered view.
- **Grouped Shadow SaaS tabs.** The tab strip is now Applications | New | AI
  Security | Posture | ITDR, with a second row for the pages inside AI Security
  (Dashboard, Applications, Agents) and Posture (Compliance Posture, Posture
  Management), matching the sidebar.
- **Shadow SaaS > AI Security: AI Applications and AI Agents.** A new AI
  Security group in the Shadow SaaS navigation. AI Applications lists every
  Grip app with AI capability (AI-Native, AI Copilot Experience, AI
  Features/Add-on) with its AI privacy profile from Grip's terms analysis:
  trains on customer data, data retention, third-party sharing, storage
  location and encryption, plus users, Grip sanction and FairTPRM state.
  Headline tiles count apps by AI depth, apps that train on customer data, and
  AI apps not onboarded; filters cover AI depth, training, sanction and
  FairTPRM state, with paging and sortable columns. Expanding an app shows the
  full privacy Q&A, policy links (https only) and certifications. AI Agents
  lists the agents Grip discovered with owner, risk score, sanction state,
  internet access, sharing, knowledge files, who they are shared with and the
  SaaS scopes they hold. Agents are mirrored from `GET /public/ai-agents` (served
  by tenants though absent from Grip's published spec) into the new
  `shadow_saas_grip_ai_agents` table on every sync or with "Refresh from
  Grip"; owner emails, file names and recipients are encrypted at rest.
- **Shared Shadow SaaS tab strip.** The section tabs (Applications, New, AI
  Apps, AI Agents, Posture, ITDR) now come from one partial,
  `includes/partials/shadow-saas-tabs.php`, instead of a copy in each page.
- **Shadow SaaS > Identity Threat Detection & Response (ITDR).** A new page
  mirrors Grip's ITDR view: active threats by severity and by status, the top
  exposed identities (threat count, worst severity, and total SaaS accounts
  from the Grip users mirror), and every threat with its type, category,
  identity, detection time and status. Expanding a threat shows the
  description, potential impacts, mitigation steps, threat details and the
  triggering event records (time, event, IP, country), with a link to the
  alert in Grip; filter by severity, status, category or text. Threats are
  mirrored into the new `shadow_saas_grip_threats` table on every Grip sync
  (one API call) or with "Refresh from Grip"; the identity name and email, the
  event logs and the threat details are encrypted at rest.
- **Collapsible Shadow SaaS navigation.** With Grip connected, Shadow SaaS in
  the left navigation becomes a collapsible group: Applications, New, Posture
  (Posture Management) and Identity Threat Detection & Response. The group
  opens automatically on its own pages and uses native `<details>`, so it
  needs no script. The tab strip across the Shadow SaaS pages gains ITDR.
- **Shadow SaaS > New tab: SaaS discovered in the last N days.** Lists every
  Grip application first seen within a chosen window (default 30 days; 7 / 30 /
  90 shortcuts or any 1-365), newest first, with first-seen date and age, user
  count (linked to the user list), category, AI depth, Grip sanction tag and
  risk, the app's FairTPRM state (pending, unsanctioned, dismissed, or onboarded
  with a link to the vendor), how Grip detected it (source platforms) and the
  Grip discovery alert. Patient zero, the earliest user Grip observed on the
  app, is shown with their first event and sign-in type, with same-day ties
  counted. Pending apps can be selected and onboarded from the tab through the
  existing onboarding path (which also marks them Sanctioned in Grip). In Live
  data mode the Grip sync now snapshots the user lists of apps discovered in the
  last 90 days (only those whose numbers changed), and "Refresh from Grip"
  fetches any that are missing. The day window is computed in the app time zone,
  which is the zone Grip timestamps are stored in.
- **Posture: Top Failed Security Domains open in a new tab.** Each domain links
  to that domain's failed checks in a new browser tab.
- **Shadow SaaS > Posture tab (Grip SaaS security posture).** When Grip is
  connected, Shadow SaaS gains Applications / Posture tabs. Posture mirrors
  Grip's Posture Management view: the general posture score (Pass / (Pass +
  Fail), the same figure Grip shows), the lowest-scoring tenants, the security
  domains with the most failed checks, and every check with status, severity,
  tenant, module and findings count, filterable by status, severity, domain,
  module and text. Expanding a check shows its risk, mitigation steps,
  compliance controls, report details and any overrides. "View findings" lists
  the violating users and resources, fetched live from Grip and never stored.
  Checks are mirrored into the new `shadow_saas_grip_posture_checks` table on
  every Grip sync (one API call), or on demand with "Refresh from Grip";
  free-text report details are encrypted at rest, and Grip text that carries
  HTML is reduced to plain text before display.
- **Apps unsanctioned in Grip show as Unsanctioned in Shadow SaaS.** A pending
  app that Grip tags unsanctioned now counts under the Unsanctioned tile and
  filter (not Pending), reads "Unsanctioned in Grip" in the status column, and
  carries a red "Grip: Unsanctioned" badge. It is derived from Grip's tag
  rather than stored, so it follows Grip if the tag changes; a dismissed app
  stays dismissed. These rows get an "Unsanction here" button that marks the
  app unsanctioned in FairTPRM and, when Zscaler is configured, adds the domain
  to the URL Category, plus Allow to onboard instead.
- **Breach alerts are now checked against their own evidence before anyone is
  told about them.** AI breach research was producing mis-attributed alerts, and
  the old guard - "at least two credible source URLs" - counted URLs without
  reading them. Two source types defeated it completely. Rolling roundup pages
  ("2026 Data Breaches", "recent breaches", "week in breach", "updated list")
  rank for practically every "<company> data breach" query and are re-dated as
  they are appended to, so they looked both credible and fresh while naming
  dozens of unrelated companies; and bare homepages or section indexes
  (`https://www.securityweek.com/`, CISA's advisories listing) satisfied the
  count while proving nothing at all. A new `BreachEvidenceValidator` grades
  every AI-researched alert in three layers: it classifies each cited URL and
  requires at least one link to coverage of *this* incident, it fetches those
  articles and requires the affected entity to actually be named on the page
  alongside incident language, and it refuses to re-raise a narrative a reviewer
  already dismissed. The same classifier also strips roundup and index hits out
  of the web-search evidence before the research model ever sees them, and the
  research prompt now lists previously dismissed narratives and spells out both
  failure modes. Replayed against the full alert history, 29 of 33 alerts a
  reviewer had marked false positive no longer generate an email, and no alert
  a reviewer had accepted is rejected.
- **Alerts that cannot be corroborated are held back from email instead of being
  sent or silently dropped.** An alert whose sources are structurally fine but
  whose pages could not be retrieved (paywall, bot wall, network error), or
  whose affected entity is not named in its own headline, is recorded with a
  `verification_status` of `unverified`, shown in Breach / Cyber Alerts with an
  "Unverified" badge and the reason, and left out of the digest email. The
  headline check is what catches name-collision mis-attribution, where genuine
  coverage of one company is filed against a similarly-named monitored vendor -
  for example, a security advisory about one company attributed to a vendor
  whose name merely starts the same way. Alerts
  refused outright are written to a new `cyber_breach_alert_rejections` table
  with the reason, so a filter that is too tight is visible rather than looking
  like a quiet scanner. Tunable through `breach_verify_enabled`,
  `breach_verify_fetch` (set to 0 on an air-gapped install),
  `breach_verify_min_articles`, `breach_verify_suppress_fp` and
  `breach_verify_fp_similarity`. Corroboration fetches are SSRF-guarded: public
  addresses only, every redirect hop re-validated, the resolved address pinned,
  and the response size capped. The Grip Shadow SaaS feed and GitHub OSINT
  findings carry their own provenance and bypass verification unchanged.
- **Marking a breach alert a false positive now actually stops it coming back.**
  Deduplication keyed on affected entity plus `alert_type`, and the
  entity-level check deliberately ignored resolved and false-positive rows, so
  the same story returned a week later under a different `alert_type` - which is
  how a vendor's "Unauthorized Access via Exposed GitHub Credentials" alert was
  raised twice, dismissed both times. A dismissed entity/headline pair is now
  remembered: a new alert for the same entity telling the same story is refused,
  with the narrative compared on meaning rather than wording, so "Data Breach
  via Exposed Developer Credentials" and "Unauthorized Access via Exposed GitHub
  Personal Access Token" are recognized as one claim. A genuinely different
  incident at the same vendor still comes through.

- **Each policy chooses which ACL groups have to acknowledge it.** Acknowledgment
  used to be addressed to every active user, which made the acknowledged
  percentage meaningless for a policy that only concerns one team. A policy can
  now name any number of ACL groups, picked when it is created and changeable
  afterwards from the policy page; the audience is the union of those groups'
  members. This scopes everything downstream: the "N of M acknowledged" figure
  and its progress bar count only the audience, the Pending Acknowledgments list
  shows only people who actually owe a signature, and a user's pending-policy
  queue no longer includes policies aimed at teams they are not in. Users
  outside the audience are not offered the acknowledge button and cannot record
  one, so a policy's compliance record stays limited to the people it was
  addressed to. A policy with no groups selected is addressed to every active
  user, which is how policies behaved before, so existing policies are
  unaffected. Changing the audience never deletes acknowledgments already given.
  Translated into all seven supported languages.
- **Policies can be retired, reinstated, or (for administrators) force deleted.**
  Retiring a policy takes it out of force without destroying anything: it drops
  off the default list, stops appearing in anyone's pending acknowledgments, and
  stops generating review reminders, while every acknowledgment record is kept.
  A "Show Retired" checkbox in the filter bar brings retired policies back into
  view, and Reinstate returns one to circulation (to published if it has a
  published version, otherwise to draft). Retiring is available for system
  policies too - `is_system` means "cannot be destroyed", not "must stay in
  force". For the case where a policy genuinely has to go despite carrying
  acknowledgments, administrators (and only administrators) get a Force Delete
  in a separate red danger zone, behind a banner stating exactly how many signed
  attestations will be destroyed. Force delete writes the policy and every
  acknowledgment it carried - including signature hashes and who destroyed them
  - to the audit log before removing anything, and aborts without deleting if
  that audit record cannot be written. It still refuses system policies. All new
  strings are translated into the seven supported languages.
- **Policies can be deleted when nothing is tied to them.** Policy Management
  previously had no way to remove a policy, so a typo, a duplicate, or an
  abandoned experiment stayed on the list forever. The policy detail page now
  offers a Delete Policy button, guarded by two rules that can never be
  bypassed. System policies (the new `is_system` flag, set on any policy that
  ships with the product) are permanent and are never deletable. Any policy a
  user has acknowledged is also permanent, because the acknowledgment is a
  digital signature an auditor may ask for long after the policy stops
  mattering; retire those instead. Everything else is a user-created policy
  nobody is tied to, and deleting it also removes its version history,
  acknowledgment records, and review schedule. Where the button would be, a
  blocked policy shows the reason instead. Both conditions are re-checked on
  the server, so a hand-crafted request cannot delete what the page declines to
  offer. Translated into all seven supported languages.
- **Vendor SRS list hides inactive vendors by default, with a "Show Inactive"
  toggle.** The Vendor Security Scores board no longer lists vendors whose status
  is `inactive` unless the new "Show Inactive" checkbox in the filter bar is
  ticked; the default view and the Reset link both exclude them. Inactive vendors
  were already excluded from rescoring and bulk actions, so this aligns the list
  with the rest of the page. The toggle is translated into all seven supported
  languages.
- **SRS / Shodan external-scan accuracy - fewer false positives.** The Shodan
  scoring engine now actively TCP-verifies every reported open port (except the
  standard web ports 80/443) with a real concurrent connect and drops any that
  do not complete a handshake, along with the services, banners, and CVEs tied
  to those ports - so a port Shodan lists as open but that is actually filtered
  no longer counts against a vendor. CVE findings are split by fidelity: only
  vulnerabilities Shodan actively confirmed (its `verified` flag) affect the
  score, while version/banner-inferred CVEs - the dominant external-scan false
  positive - are shown for awareness, labeled "low fidelity - not scored," and
  excluded from the grade (so a vendor scored only on inferred CVEs may see its
  score rise on the next rescan). Host attribution is cross-checked against live
  authoritative DNS, dropping stale Shodan-cached attributions (a failed lookup
  fails open, so a DNS hiccup never discards data). Both the active port check
  and the DNS attribution check are on by default and can be disabled per
  deployment from Admin -> SRS -> Shodan (Scan Accuracy). On the vendor SRS
  details page, each negative Security Signal now expands to list the hosts that
  carry it and, below, the scanned hosts that do not.
- **Full application internationalization (i18n).** Every user-facing string
  across ~40 admin and vendor pages - including Shadow SaaS, Grip, the GRC suite
  (dashboard, assessments, audits, frameworks, controls, crosswalk, risks,
  FAIRScore, reports), SRS/Shodan-SRS, SAML, Lockdown, Scheduler, Users, Groups,
  Workflows, Backup, Email, API Tokens, Field Reference, Assessment Templates,
  vendor onboarding, fourth-party risk, vendor assessments, and the procurement
  cyber-status pages - is now routed through the `t()` translation layer instead
  of being hardcoded in English (~2,900 new catalog keys). Every key is
  translated into all seven supported languages (Spanish, French, Italian,
  Portuguese, Ukrainian, Hindi, and Simplified Chinese); any key without a
  translation falls back to English, so no page can regress to a raw key.
  Inline HTML, printf placeholders, and product/brand names are preserved
  verbatim across all locales.
- **AI "Auto-Fill from Certifications" documentation.** The in-app
  documentation now covers filling assessment questionnaire answers from a
  vendor's current certification documents when an AI provider is configured,
  and the documentation's anchor navigation and language FAQ were corrected.
- **License - Fair TPRM Community License 1.0.** The project now carries an
  explicit `LICENSE.md`. It is a source-available license: the software is free
  to use and to modify, including tailoring it to the needs of the person or
  company using it, with no obligation to distribute changes. The software may
  not be sold or resold for profit without the prior written permission of Fair
  TPRM, and all authorship and attribution notices must be preserved. (Not an
  OSI "open source" license, because it restricts selling.) The license also
  ships inside the product image at `/var/www/html/LICENSE.md`.
- **Cyber Status notes - edit & delete.** On the Procurement Cyber Status page, a
  procurement update/note can now be edited or deleted by an administrator, any
  cyber_tprm member, or the note's original author (a per-object check, re-validated
  server-side). Edited notes show an "edited" timestamp, and every edit and delete is
  audit-logged.
- **Access control - custom ACL groups.** Alongside the shipped default groups
  (administrator, cyber_tprm, procurement, stakeholder, auditor, cyber_grc,
  grc_contributors), super administrators can create custom groups, **copy
  ("clone") permissions** from any existing group, and tune a per-permission
  matrix with **Read vs Read/Write** capability presets. The default groups are
  protected - non-deletable, name-locked, and their permission set is read-only.
- **Grip Shadow SaaS - Live vs Local (Hydrated/cached) data source.** A toggle to
  serve Grip data either live from the API per view or entirely from the hydrated
  local database snapshot.
- **Grip Shadow SaaS breach feed.** Grip "Security Incident Detected" alerts flow
  into Breach / Cyber Alerts, with impacted-user counts, originating Grip SaaS app,
  and affected domain; un-onboarded apps surface as "Shadow SaaS / N users", and a
  breach drills into the affected-users roster (fast paged drill-down with filters).
  A Shadow SaaS alert is promoted to a vendor breach if that app is later onboarded.
- **Grip affected-users search.** The affected-users drill-down
  (`grip-saas-users.php`) gains a search box to find a user by first name, last
  name, or email address. Because the roster's name and email columns are
  encrypted at rest, the match runs over the decrypted snapshot in the
  application layer (like the column sorting); it composes with the existing
  authentication filters and is preserved across sorting and pagination.
- **Breach / Cyber Alerts bulk actions.** A multi-select toolbar on the Breach
  Alerts list to acknowledge, mark false-positive, or delete several alerts at once
  (delete is admin-only).
- **Grip "Truncate Data" admin action.** One click in Shadow SaaS → Grip → Last Sync
  clears all locally-served Grip data (mirror tables, Grip-projected `shadow_saas`
  rows, and the curated telemetry stamped on vendor records), leaving non-Grip data
  and sync history intact.
- **Grip sync live progress.** The Shadow SaaS → Grip → Last Sync card shows a live
  roster-hydration percentage (apps processed / total) above the Stop Sync button,
  updating while a sync runs.
- **Grip PII encrypted at rest.** Personal data in the Grip mirror tables (emails,
  names, organizational unit, manager, primary contact, and the raw payload) is
  encrypted with the application key (`config.php`) before being written, and
  decrypted on read for the web GUI and API. Columns widen to `TEXT`, their plaintext
  indexes are dropped, and sorting on those columns moves to the application layer.
- **SecurityScorecard (SSC) rating.** An SSC letter-grade column on the Shadow SaaS
  and vendor SRS lists, and on the vendor onboarding **SaaS Data** tab (Grip-sourced).
- **Vendor onboarding "SaaS Data" tab.** Vendors matched to a Grip Shadow SaaS app
  get a read-only SaaS Data tab on their onboarding record. It surfaces the curated
  Grip telemetry stamped during sync: first-discovered date, active-account count
  (linking to the affected-users drill-down), risk and category signals, and the
  SecurityScorecard rating, all without leaving the vendor page.
- **Vendor Action Plan.** A per-vendor Action Plan tab plus a Vendor Remediation
  Schedule cron: scheduled actions with due dates, multi-assignee support, email
  notifications (editable recipient addresses), and editable/deletable status notes.
- **Onboarding role-based field gating.** Per-section and per-question/field
  **visibility** and **edit** grants (`visible_roles` / `editable_roles`), with
  custom onboarding fields editable on the vendor page and hidden-by-default.
- **Custom Data field types.** Multi-select (checkbox / button group), Phone, and
  VAT question types render with their dedicated widgets.
- **Custom vendor onboarding fields.** Onboarding templates can define custom
  fields that have no standard vendor column; their values are captured per vendor
  and editable on the vendor's **Custom Data** tab. Visibility and editing follow
  the onboarding role-based field gating above.
- **Custom onboarding fields in export and the API.** Custom field values are
  surfaced beyond the UI: the vendor onboarding **CSV export** adds one
  `custom:<field_name>` column per field (the union across exported vendors), and
  the **REST API** single-vendor response returns a `custom_onboarding_data` array
  (field_name, label, value, type, section, template_name). Both read from the same
  source as the Custom Data tab and apply the same role-based visibility.
- **4th-Party Risk.** Surface subprocessor concentration across your vendors and
  act on it: bulk-assign assessments that send emails and track reminders, plus a
  **Send Assessment** flow that picks the vendors leveraging a given subprocessor
  and sends them an assessment survey (an RFI-style request for information).
- **Vendor assessments: download as a fillable Excel workbook (.xlsx).** Alongside
  the fillable PDF, an assessment can be downloaded as a real `.xlsx` workbook and
  filled in Excel, Google Sheets, or LibreOffice. The Assessment sheet is
  unprotected for easy editing, single-choice questions get in-cell dropdowns, and
  conditional questions gray out when they do not apply (a formula-driven rule that
  reacts live as the controlling answer changes). The assessment's Reference lives
  on a hidden "Internal Use" sheet so the file can be matched back on import. Built
  with no third-party library (hand-written OOXML).
- **Unified assessment import (PDF, Excel, or CSV).** The import control on the
  vendor assessment view accepts a completed PDF, Excel (.xlsx), or CSV in a single
  upload; the format is detected automatically and answers are merged into the
  existing responses. The file's Reference must match the assessment before
  anything is written.
- **`setup_docker_install.sh` - version, network exposure, and reverse proxy.**
  Run with no arguments the installer prompts for the version to install
  (`2.6.2` and `v2.6.2` are both accepted and normalize to the `v2.6.2` image
  tag; the tag is validated against the registry before anything is downloaded),
  whether to publish port 8080 to the network or to the host only, and whether to
  configure an nginx reverse proxy. Every prompt has an equivalent flag
  (`--version`, `--expose host|network`, `--port`, `--nginx` / `--no-nginx`,
  `--domain`, `--email`, `--tls`, `--yes`), and passing any flag makes the run
  fully unattended, so the script is usable from cloud-init and configuration
  management. With no arguments it installs `v2.6.2` and publishes 8080 on
  `127.0.0.1` only, as before. `--nginx` terminates on port 80 (optionally with a
  Let's Encrypt certificate via `--tls`) and keeps 8080 bound to the loopback
  interface. Prompts read from `/dev/tty`, so the documented
  `curl ... | sudo bash` bootstrap still works.
- **`setup_docker_install.sh` verifies the admin credentials it prints.** After
  the container is healthy the installer checks the generated password against
  the bcrypt hash in the database and says so. If they disagree it prints a
  tested reset recipe instead of a password that will not work.

### Changed
- **Large pages and classes split into modules.** The SRS details and list pages, Shadow SaaS, the vendor
  questionnaire, GRC assessments and audits, fourth-party risk, FAIR analysis, the cyber to-do list and the onboarding
  list are now short outlines that include one file per form action, data load and page section
  (`includes/pages/<page>/`). The SRS scanning client and the assessment service are split into traits by job
  (`includes/classes/<Class>/`). No behavior change: every page renders the same HTML, and every method keeps its
  signature and body.
- **More classes split into traits by job:** the Grip integration, the email service, the SRS scoring service, the
  WAF lockdown service, the contract service and its document, review and AI platform classes, and breach alerts. The
  factory-default email templates now sit in one file per category under `includes/classes/Email/`, as the legal
  ones already did. No behavior change.
- **More pages split into modules:** the dashboard, profile, vendor assessments list, vendor detailed summary, FAIR
  reports, GRC controls, risks, frameworks and FairScore, the vendor onboarding import, the annual review page, Shadow
  SaaS posture, and the Admin email and version sections (`includes/admin/<section>/`). Every page renders the same
  HTML. The duplicate copy of the Admin email section in the patch tree is removed; the image already used the other.
- **More split into modules:** the Admin Shadow SaaS (Grip/HERO), Users, Lockdown and AI integration sections, and
  the cyber to-do, SRS, vendor privacy review and FAIR calculator classes (the calculator's traits sit in
  `includes/FairCalculator/`). No behavior change. The duplicate copy of the AI integration section is removed too.
- **Fillable assessment PDF:** its layout engine moved out of the download endpoint into its own class, split by job
  (layout, inputs, finishing, fields). The PDFs come out byte for byte the same.
- **GRC Cyber Report PDF:** the report endpoint is now a short outline. The pages are built in modules under
  `includes/reports/grc-cyber-report/` and its helpers in a partial. The PDF comes out byte for byte the same.
- **GRC services split into traits:** the unified assessment service and the GRC framework service are each split
  by job (catalog, assessments, responses, scoring, workflow, seeding; frameworks, controls, compliance, scopes,
  catalog). No behavior change.
- **Six more pages split into modules:** Contracts, FAIR dashboard, GRC policies, Annual Reviews, the assessment view
  and Cyber Review Status now keep their data, actions, styles, views and scripts in `includes/pages/<page>/`. Each
  renders the same HTML.
- **More classes and pages split:** the contract seal, API token and breach evidence classes are split into traits,
  and the GRC evidence, breach alerts, Grip app users, FAIR report and user import pages into modules. No behavior
  change.
- **Admin sections split:** Security Rating Service (UpGuard and Shodan), API tokens, workflow rules and assessment
  templates are short outlines over `includes/admin/<section>/`. The duplicate copy of the assessment templates
  section in the patch tree is removed. Each renders the same HTML.
- **Six more services split into traits:** HERO sync, Shadow SaaS requests, contract renewals, policies, backups and
  the SharePoint integration. Every method keeps its signature and body apart from re-pointed paths.
- **More pages split:** the GRC Cyber Report editor, framework report, GRC dashboard, vendor domains, Shadow SaaS
  requests, SRS score import, Shadow SaaS compliance, GRC monitors, FAIR analysis import, analysis result, ITDR and
  documentation pages keep their outline and load data, actions, styles and scripts from `includes/pages/<page>/`.
  Each renders the same HTML.
- **Admin settings sections split:** Backup, SQL Updates, SAML, General and Risk Scoring move their form handlers
  to `includes/admin/<section>/actions.php`, and the Scheduler drops its unused copies of the crontab helpers (the
  shared `includes/cron-jobs.php` versions always load first). Each section renders the same HTML.
- **Access control, sign-in and SAML classes split into traits:** ACL (membership, groups, group management, SAML
  sync), Auth (password login, two-factor, sessions, impersonation) and SAMLHandler (login, validation, attributes,
  logout, XML). Every method keeps its signature and body; the one re-pointed path loads the same SAML library.
- **Assessment import, Excel download and GRC report endpoints slimmed:** the import's readers and answer mapping, the
  GRC report builders and the `.xlsx` writer class move to `includes/partials/` and `includes/classes/`; the
  endpoints load them before first use. Every function is unchanged.
- **Bootstrap helpers split:** the helper functions in `includes/init.php` move to `includes/init/` by subject
  (access checks, core and text, risk settings, UI). init.php loads them before anything else, as PHP did when they
  were declared inline, and the unused duplicate copy of init.php in the patch tree is removed. Every function is
  unchanged.
- **Legal email templates** moved into their own file, so the email service is easier to read. No behavior change.
- **Lockdown allowed-paths list** moved into its own file, so the lockdown service is easier to read. No behavior change.

- **Easier code for a development team to work in.** The contract page is now a short outline plus one file per
  card, with its form handling, helpers and styles in their own files; the e-signature service is split into its
  signer, layout and completion parts. No behavior changes: the pages render the same HTML as before. A new
  `docs/ARCHITECTURE.md` explains where things live, how a request flows, the security rules and how to add a
  page, class, endpoint, schema change or translation.

- **Signer numbers explained when sending for signature.** "Signer 1" in the signature field designer is row 1
  of the signer list, "Signer 2" is row 2. The designer now shows each signer's side (and name in the picker) as
  the rows are filled in, and both sections say how rows, fields and signing order go together.

- **Vendor risk card shows where each clause stands.** A progress line (to do, in progress, done) and three
  groups replace the single long table. A clause with AI edits drafted but not applied says so and links to the
  draft; a draft that found nothing to change says that too. Added clauses stay in progress until the vendor
  answers, and covered ones fold under Done. Each row's analysis, fallback and red line sit behind one Details
  link. The missing banner and Add all skip clauses that already have a draft waiting, so nothing is added twice.
  In Ask AI, older drafts for the same clause are marked as replaced and folded away.
- **Vendor onboarding page split into modules.** The 10,000-line page is now a short
  entry file plus focused modules under `includes/pages/vendor-onboarding/` (setup, form
  handlers, styles, one per tab, scripts). Behavior is unchanged; unused score-tab script
  was removed.
- **CLM: versions made in the app are named "file_vNN.docx".** Adding
  protections, applying suggestions, saving a review, preparing the copy for
  signature and inserting AI language each used to add a suffix to the name
  (so names grew to "-reviewed-protections-protections-..."). They now take
  the original name without earlier suffixes or version numbers and add the
  new version's number, for example "MSA_v20.docx". Uploaded files keep
  their own names.
- **CLM AI review: "Deviates" now reads "Worse than our fallback"**, in
  every language, so the status says what it means.

- **Shadow SaaS notes can be edited and deleted.** Authors can edit or delete
  their own notes (an edited note is marked with the time); administrators can
  delete any note. Each edit and delete is audited with the text it replaced
  or removed.
- **Fonts are served locally.** Pages load the Roboto font and the signature
  font from the application instead of an external font service, so they work
  without internet access and under the content security policy over HTTP.
- **REST API v2: an unknown `/vendors/<name>` path now answers 404.**
  Before, it quietly returned the vendor list.

- The assessment audit entries no longer record the assessment link token
  (`assessment_submit` became `assessment_answered`, `assessment_email_sent`
  became `assessment_sent`); the token grants access to the questionnaire.
- **The image records the runtime versions it was built with.** Each build
  writes the installed PHP, Apache, OpenSSL, MariaDB, glibc and curl versions
  to `/usr/local/share/fairtprm/runtime-versions` (outside the webroot, so it
  is not served over HTTP) and prints them in the build log. Read it with
  `docker run --rm --entrypoint cat dockerregistry.fairtprm.com/fairtprm:v2.6.2 /usr/local/share/fairtprm/runtime-versions`.
- **Compliance Posture shows only what Grip can observe.** Checks Grip
  reports as Excluded, Pending or Undetectable are left out, and so is any
  control, or framework, with nothing passing or failing. The framework score
  is now the share of observed checks that pass, instead of controls with no
  failing check, so one failing check no longer zeroes out a broad control.
  A framework's page notes how many mapped controls were hidden.

- **Bundled Grip API reference refreshed from Grip's public spec.** The admin-only
  OpenAPI and Postman files under `app/grip-reference/` are now generated from
  the export published on Grip's documentation portal instead of a customer
  tenant, and pick up the Threats, ITDR Actions and CyberArk password-reset
  endpoints.
- **`init-db/` is now built from the repository rather than inherited from the
  base image.** The three seed-schema files were previously outside the image
  overlay, so edits to them in the repository never reached a build and the two
  copies drifted apart unnoticed. They are now copied from source like every
  other shipped file, which makes the repository authoritative and lets the
  drift checker enforce that they match. `init-db/01-grc_schema.sql` is also
  brought up to date with the `is_system` column and the `grc_policy_ack_groups`
  table. That file is a reference copy that nothing loads at runtime -- the
  entrypoint seeds from `00-master_schema.sql` and `grant_remote_access.sql`,
  then applies `sql_updates/*.sql` -- but it is the file a reader is most likely
  to consult, so it should be accurate. All `.sql` paths remain denied over HTTP.
- **Promoted 2.6.2 to the stable release line.** `2.6.2` supersedes `2.6.1` (now
  frozen as the final 2.6.1 codeset) and is published to both the `master` and
  `2.6.2` branches. Removed the "pre-release / not-yet-production-ready" language
  from the README and CHANGELOG accordingly.
- **Vendor assessment certificate upload is now template-driven, not ISO-only.** The
  "have a certificate?" modal on the vendor assessment page now shows the template's
  **Certificate Upload Instructions** as its body text (falling back to the generic
  description when none are set), so a template can invite any certificate - ISO
  27001, SOC 2 Type 2, etc. - rather than only ISO 27001:2022. The modal heading,
  the upload panel title, and the post-upload confirmation title were generalized
  from "...ISO 27001:2022 Certificate..." to "...Certificate..." across all eight
  locales (en, fr, es, it, pt, uk, hi, zh-Hans).
- **Grip Local (Hydrated/cached) mode is now strictly database-only.** Pages serve
  exclusively from the hydrated snapshot with **no per-view Grip API calls**; an
  empty snapshot renders empty until the next sync, rather than lazily re-fetching.
- **Grip sync hydrates per-app user rosters in Local mode, incrementally.** A sync
  snapshots the roster for **all** apps with users (not just breached/on-demand
  apps), so Local mode serves every roster from the DB - but re-fetches an app's
  roster only when it has **changed** (keyed on user counts + activity timestamps
  already returned by the app list). Unchanged apps are skipped with **no API
  call**, cutting a steady-state re-sync from ~one-call-per-app down to just the
  apps that changed. Roster fetches now **retry with exponential backoff** and honor
  `Retry-After` on timeouts / 429 / 5xx, are gently throttled to ease load on the
  Grip API, and **replace each roster atomically** so a failed fetch keeps the
  cached roster instead of clearing it. Switching Live ↔ Local never deletes the
  cache (only the Truncate action does).
- **MariaDB tuning - InnoDB buffer pool 128M → 512M.** The stock pool cached only a
  fraction of a data-heavy tenant's DB; 512M keeps the hot working set in RAM. The
  pool is allocated lazily, so the many small tenants sharing the image are
  unaffected.
- **Grip roster table slimmed.** The per-app roster no longer stores the unused
  encrypted `raw_payload` copy (the flattened columns carry everything rendered),
  and a redundant index was dropped - shrinking a fully-hydrated roster table ~4-5x
  (≈1 GB → ≈225 MB on a large tenant; the upgrade reclaims the space in place).
- **`grip-saas-users`** resolves the app name for onboarded vendors, with a live
  fallback in Live mode.
- **Version cutover to 2.6.2** - Dockerfile reconcile, REST API version aligned to
  2.6.2, and removal of a dead seed loop.
- **Fillable assessment PDF now works in web browsers, not only Adobe Acrobat.**
  Checkboxes carry baked appearance streams so they render and toggle in Chrome,
  Edge, and other PDFium-based viewers (they previously relied on
  `/NeedAppearances`, which only Adobe honors). A typed-name signature field lets a
  signer sign in any viewer; the Adobe-only digital-signature and date-signed
  fields are hidden in browsers and revealed only in Adobe, which can actually use
  them.
- **Assessment Templates: deactivated templates are hidden by default.** The admin
  Assessment Templates list now shows only active templates; a "Show Deactivated (N)"
  button reveals the deactivated ones on demand (and toggles back to "Hide"), keeping
  a long-lived tenant's list focused on templates in use without losing access to
  retired ones. Localized in all eight locales.

### Fixed
- **Admin > Risk Scoring did not save.** Save Settings (risk levels, colors and categories) and Save Maturity
  Settings showed no message and stored nothing, so the defaults stayed in force. Both now save and confirm.
- **A GRC monitor toggle could report a change that never happened.** Enabling or disabling a monitor id that does not
  exist, as from a hand-edited form, showed "Monitor enabled." It now changes and reports nothing, the same as
  editing a missing monitor.
- **An empty SRS score CSV upload gave a server error.** Uploading an empty file to the SRS score import returned an
  HTTP 500, and a file holding only a blank line was accepted as an import of nothing. Both now show "Unable to read
  CSV file." on the page.
- **Framework order changed between views.** Several GRC frameworks share the same sort position, so the GRC Cyber
  Report, the FAIR score page and control details could list them in a different order each time. Ties now fall
  back to the framework's id, so the order stays the same.
- **FAIR prefill** could take its answers from the most recent completed assessment of any kind; it now ignores the COI form.

- **Search in the sidebar did nothing when clicked on many pages.** The shared sidebar script caught every click inside the sidebar to handle links, which also swallowed the Search button's click, so the search box never opened and typing went nowhere (the / and Ctrl+K shortcuts still worked). It now handles links only.
- **Create New Assessment window on short screens.** The window was taller than many laptop screens and its
  Create button could not be reached. It now fits the window: the form scrolls inside it and the buttons stay
  in view. The send-email window on the same page is capped the same way.

- **A clause added with "Draft the edits" still showed Missing.** The vendor risk card counted clauses added
  with Add to document or Replace, but not AI-drafted edits, so it kept offering to add the same clause again.
  It now shows "Added in vN" for those too, including drafts applied before this fix.
- **CLM edits refused inside clauses we added.** Edits drafted for a
  clause added with "Add to document" (still a pending tracked insertion)
  were refused as "inside another tracked change". Text in your own pending
  insertion is now changed in place, as Word does. Text inside the other
  party's tracked change is still refused, now with a message to accept,
  reject or propose wording for that change first; links and fields stay
  refused.
- **CLM Settings page showed no content.** Its style block was never
  closed, so the browser read the whole page as styles and showed a blank
  page. Fixed.

- **CLM: "Add to document" appended clauses the contract already had.** A
  protection the AI review found in the document but rated below our
  fallback was added again as a new clause before the signature block
  instead of being changed where it was. It is now rewritten in place, from
  the start of the quoted sentence to the end of the last one (the clause
  number, heading and other sentences stay), as a tracked change; only a
  missing clause is added. Instruction text ("Replace the second sentence
  of ...") is refused instead of being pasted into the contract.

- **CLM: sealing could fail after everyone signed.** When the last
  signature was the first thing in its request to need the signature page
  or the Certificate of Completion, sealing failed ("Class Dompdf\Options
  not found") because the PDF library was loaded only as a side effect of
  sending an email. It is now loaded where it is used. Retry the seal on any
  request that shows "the executed copy could not be sealed".

- **CLM: the vendor's copy opens with Track Changes on.** Copies made for the
  other party (vendor portal download, copy for the other party) showed our
  tracked changes but were not in Track Changes mode, so the vendor's edits
  were not tracked.
- **CLM: changes made without track changes inside our own pending tracked
  changes.** When the vendor edited text inside one of our tracked
  insertions without tracking, the check rejected our changes too: our
  pending clauses showed as removed and the edit was attached to the next
  paragraph. Our pending changes now count as ours (Word keeps their author
  and date to the minute); a clause of ours they rejected is marked as such.
- **CCPA and other vendor assessments: missing answers.** On submit, a modal
  lists what is missing and takes the respondent to the field; a required
  follow-up names the question and answer it depends on.

- **Posture Management links for stakeholders.** A user in both the
  Stakeholder and Posture Management groups got the stakeholder-only menu,
  which had no Posture Management or ITDR links. Users created by SAML sign-in
  are stakeholders by default, so this hid Posture Management from members
  who were also stakeholders. The stakeholder menu now shows both links when
  the user has Posture Management access.
- **Buttons in contract emails.** Five contract email templates used a
  quadruple-brace placeholder, so the button link was never filled in and
  could not be clicked (including "Please sign").
- **Test email no longer hangs.** SMTP connections and sends now time out
  after 30 seconds, and port 465 with TLS selected uses implicit TLS.
- **PDF text for the vendor AI summary.** Reading text from a vendor's PDF
  documents failed silently under the web server's path restriction, so the
  AI summary ignored them.
- **Permissions by code.** Fresh installs granted auditors
  `annual_review.create` and `assessment.create`, procurement
  `assessment.create`, and stakeholders `assessment.read` and
  `assessment.update`, because grants were seeded by numeric permission id.
  Grants are now set by permission code and the extra grants removed.
- **API v2 `GET /vendors/{id}/assessments`** always failed (it queried a
  `vendor_id` column that does not exist); it now lists the vendor's
  assessments.
- **API v2 `PUT /vendors/{id}`** let any write token change `vendor_tier` and
  `additional_information` without an audit entry. Those fields now require
  the administrator or Cyber TPRM role, and every API vendor change is
  audited with old and new values.
- Hidden conditional questions are no longer listed as unanswered on the
  internal assessment view.

- **Assessments created by a workflow rule now notify like manual ones.**
  A manual send copies the vendor's stakeholder by default, but a
  workflow-created assessment emailed only its recipient, so nobody inside the
  company heard about it. The stakeholder now gets their own copy, marked as
  sent by the workflow. When the email cannot go out (no contact email on
  file, an invalid address, a failed send, or email turned off), the attempt
  is audited with the reason and the stakeholder is sent the link to pass on.
  Previously nothing was sent and nothing was logged. A workflow send is also
  recorded as the initial send, so the daily reminders job no longer emails
  it a second time.
- **Image builds failed on PHPMailer security advisories.** Composer
  refuses every PHPMailer release before 7.4.0 because of the advisories
  published on 2026-12-04 (header, address and MIME injection, STARTTLS
  buffering, ReDoS in `html2text()`), so the image no longer built. It now
  installs PHPMailer 7.4 or later (7.5.0 at this build). The only breaking
  change in 7.x is a static `setLanguage()` for subclasses, which the app
  does not use.
- **Assessment Email button: checked per assessment.** The send endpoint
  now checks that the user may act on that assessment's vendor. Scoped
  stakeholders can email their own vendors' assessments; auditors cannot email
  any. The vendor name in the email comes from the record, not the request,
  and completed assessments are refused.

- **REST API v2: control writes are validated and limited.** `POST` and
  `PUT /api/v2/grc/controls` now need a token user who may edit controls
  (admin or cyber_grc), as on the controls page. `effectiveness`,
  `last_tested_at` and `next_test_due` are refused with 400, because control
  tests and monitor runs set them. Enum fields and empty titles answer 400
  naming the field; a bad enum used to be a 500. `owner_user_id` must be an
  active administrator or cyber_grc user, the same users the control form
  offers; any user id used to be accepted. A JSON array body gets 400, and
  `PUT` on a missing control gets 404 instead of 200 with no data. Changed
  fields are audit-logged with their before and after values. The API
  reference no longer lists a `status` field controls do not have.

- **REST API v2: control sub-paths no longer act on the control.** Any path under
  `/api/v2/grc/controls/{id}/` was treated as the control itself, so for example
  `PUT /grc/controls/{id}/anything` updated the control. Unknown sub-resources now
  answer 404.

- **Iframe embed tokens did not work.** Every embed link answered HTTP 500,
  the one-time raw token was never shown after Create (the admin page is
  rendered in two passes and the first one consumed it), Revoke reported
  success without revoking, and the `embed_tokens` table and the session
  bootstrap change in `init.php` were never baked into the image. Links now
  validate and redirect to their return path with the `tprm_embed` cookie,
  the token is shown once, Revoke takes effect immediately, and the table is
  created by the schema update (now valid on MySQL as well as MariaDB).
  Known limitation: the embed session is not yet signed in, so the framed
  page still asks for a login.
- **REST API: vendor SRS scores and FAIR analyses returned HTTP 500.**
  `GET /api/v2/vendors/{id}/srs` queried a column that does not exist and
  `GET /api/v2/fair/analyses` selected columns the table never had. Both now
  answer. SRS scores come back newest first with their category breakdown;
  FAIR analyses return the decrypted risk level and annualized loss
  expectancy, scoped like the FAIR results page (administrators and Cyber
  TPRM see every analysis, everyone else their own).

- **Create Monitor never created a monitor.** The GRC > Continuous Monitors
  form did not set the monitor reference the database requires, so every
  create failed. Monitors now get the next `MON-###` reference. The form now
  offers only the supported collectors, checks that an open-ctem monitor uses
  the open-ctem integration and a known check, requires the collector config
  to be a small JSON object, and accepts only existing controls.

- **Create / Edit Workflow Rule buttons off screen.** On common laptop and
  desktop screens at 100% zoom (seen in Edge) the modal ran past the bottom of
  the window with no scrollbar, so Create Rule / Update Rule could not be
  clicked without zooming out. The modal now fits the window: the form scrolls
  inside it and the Create/Update and Cancel buttons stay pinned in view.

- **Editing a user no longer removes roles they were given separately.**
  Saving the Edit User form re-applied group memberships from its two admin
  checkboxes every time, not only when a checkbox changed. Editing the name or
  email of an administrator who held the role through the Administrator group
  removed that group, and editing any Cyber TPRM member who was not an
  administrator removed their Cyber TPRM role. Groups now change only when one
  of the admin checkboxes actually changes.

- **Assigning groups right after creating a user no longer ends in a 403.**
  On Admin > Users, the page shown after Create or Edit User is the result of
  that form post. Saving group assignments then reloaded the page, which made
  the browser re-send the create or edit form with its already-used security
  token, and the server answered 403. The groups had been saved, but the admin
  landed on an error page. Saving now returns to the Users page with a normal
  page load, and a failed save shows "Failed to update user groups" instead of
  failing silently.
- **The dashboard now follows Profile > Dashboard Modules.** The selection was
  saved but never applied: the dashboard showed a fixed set of cards based on
  role (four for an administrator), and Annual Reviews and GRC Compliance had
  no card at all. Every card, plus the Cyber To-Do and Administration
  sections, now shows only when it is selected. A user who never saved a
  selection sees every module they have access to. Profile and the dashboard
  share one list of who may see which module, Annual Reviews and GRC
  Compliance cards were added, and the Contracts card opens the contracts page
  instead of the onboarding list. Up to 10 modules can be selected (was 9), so
  every module can be shown at once.

- **Profile changes save on installs reached at a non-default port.** The
  same-origin check behind every Profile form compared the browser's Origin
  host with the server's host header. The host header includes the port on a
  non-default port (for example `http://10.0.0.5:8080`), so the two never
  matched and every Profile save (password, two-factor setup, theme,
  dashboard modules) was refused with 403. The check now requires the host
  and the port to both match, with 80 and 443 assumed when no port is given.
  A different host or port is still refused. Installs served on 80 or 443,
  including those behind a reverse proxy, were not affected.

- **The vendor onboarding CSV import now promotes an alternate named in
  `stakeholder_username` to stakeholder.** Before, the existing link made the
  import skip the user, who stayed an alternate while the results said
  "Stakeholder".

- **Changing a vendor's stakeholder on the SRS details page no longer fails
  when the new stakeholder is already linked to the vendor** (for example as
  its owner or an alternate). The (vendor, user) link is unique, so the plain
  insert errored and the vendor was left with no stakeholder. It now promotes
  the existing link. Handing a vendor off at annual review to a user who is
  already an alternate likewise makes them the stakeholder.

- **FAIR breach costs no longer scale linearly with record count.** A flat
  per-record rate times the record count overstated large breaches: one vendor
  with 120,000 PII records was priced at $19.2M primary loss. Per-record
  averages (IBM/Ponemon) fold fixed response costs into each record, and
  published fits of real breach costs grow sublinearly with size. Records up to
  a threshold (default 10,000) now cost the full rate; beyond it, cost grows
  by a configurable exponent (default 0.76, the Jacobs 2014 fit; 1.0 restores
  the linear model). The AI-assisted FAIR analysis prices records with the same
  formula, and its primary and secondary losses are held to within 20% of the
  server's values. Admin > FAIR Defaults adds the threshold, the exponent and
  an optional per-incident loss ceiling (off by default). The FAIR form now
  shows the scaled rate and asks for unique people, not raw rows. Existing
  analyses keep their stored results until re-saved.
- **The FAIR Defaults revenue-cap preview never updated.** Its script was
  blocked by the Content Security Policy; it now runs as you type.
- **Onboarding a Grip app from Shadow SaaS lost its Grip data.** The new
  vendor's SaaS Data tab showed only the privacy and file-sharing review: the
  Grip telemetry (active accounts, first discovered, last used, sanction tag,
  category, compliances, SAML/MFA) and the SecurityScorecard rating were not
  copied when the Shadow SaaS row was replaced, and only reappeared after the
  next Grip sync matched the vendor by domain. Onboard Selected and Allow now
  fetch the app from Grip and stamp the vendor right away; if Grip is
  unreachable, the onboarding still succeeds and the next sync fills the data in.
- **A sidebar click could look like it did nothing.** Every sidebar link
  (admin and platform) sent two requests for the page: the menu script
  navigated without cancelling the link's own navigation, and the second
  request waited on the first one's session lock. On a slow page such as
  Admin > Integrations > Shadow SaaS the first click seemed dead. A click now
  loads the page once.

- **Run review now could look like it did nothing.** The button was disabled
  without explanation until Use AI was saved, and a lock file left by the
  scheduled run could make manual runs skip silently while the page reported
  success. The button now always works and says exactly why a review cannot
  run, the page confirms the background job really started, a running
  review shows live progress, and lock files no longer block across users.
- **AI model shown for FAIR analysis on the Custom platform was wrong.** The
  Custom platform always sends its own request template, but the test
  messages named a leftover OpenWebUI model. They now show the gateway's model
  label (set under AI Integration > rates). Queued AI jobs are logged under
  their own feature name (fair_analysis) in AI usage.
- **A vendor page link to the SaaS Data tab opened the Vendor tab instead.**
- **A revoke request from one waiver page could revoke another kind of
  waiver.** Revoke now matches the waiver kind before changing anything.
- **Vendor privacy "due" counts and 30-day spend used the database clock**,
  which can differ from the application time zone; they now use application
  time.

- **AI token usage from Anthropic web searches was under-counted.** Only the
  last round of a multi-round search reported usage; rounds are now summed.

- **Sorting Shadow SaaS by SSC did nothing.** The SSC (SecurityScorecard)
  header linked to a sort the query did not recognize, so the list stayed in
  date order. It now sorts A to F, unrated apps last.
- **Tolerating rows that were already dismissed now updates Grip.** Dismiss
  and Tolerate Selected only wrote to Grip when a row's status changed, so
  apps dismissed before the Grip sync existed (shown under Tolerated) stayed
  New or Sanctioned in Grip even when re-tolerated. They are now written as
  Tolerated whenever Grip shows anything else. Bulk Dismiss and Restore write
  the first 25 to Grip in the request and queue the rest, which the Grip
  New-App Discovery job (every 15 minutes) or the next full sync writes,
  retrying failures.

- **Grip sync was quietly pulling only part of the tenant's SaaS apps, so many
  vendors never got Grip telemetry.** Grip's list endpoints sometimes return one
  row fewer than the requested page size (199 of 200) in the middle of a list.
  The client took any short page as the last one, so a sync could stop after
  599 of roughly 2,700 apps and still be logged as successful. Which apps made
  the cut changed with Grip's ordering, so vendors gained and lost their SaaS
  Data tab, SecurityScorecard grade and breach user counts from one night to
  the next. App, user and per-app roster pagination now advance by the page size
  requested and stop only on an empty page, with a repeated-page check and a
  page cap as backstops. The live roster view on `grip-saas-users.php` also no
  longer drifts past the requested window after a short page. The next sync
  after upgrading fills in the missing vendors.
- **Creating or editing a user on Admin -> Users silently did nothing.** The
  Create User and Edit User modals are the only two forms carrying
  `data-disable-on-submit`, the double-post guard added with the CSP hardening.
  Its handler disabled the submit button from inside the form's own `submit`
  event, but the browser builds the submission's entry list only after those
  handlers return, and disabled controls are left out of it - so the button's
  own `name="create_user"` / `name="update_user"` pair never reached the server.
  The POST arrived carrying the username, full name, email and password but no
  action key, matched none of the handler's branches, and fell through to a
  plain re-render: HTTP 200, no new user, no audit entry, no error message and
  nothing in the PHP log. The guard now disables the button one task later, so
  the action key survives in the request while double-posting is still blocked.
  Affects 2.6.2 only; `data-disable-on-submit` does not exist in 2.6.1.

- **Confirmation prompts across Admin, Vendors and Breach Alerts never appeared,
  and the SRS "Un-score" button did nothing.** A sweep of the rest of the app
  found 24 more inline event handlers that the Content-Security-Policy discards,
  in the same way as the GRC ones below. The most serious were confirmations
  that were written but never asked: on Admin -> Lockdown, "Disable WAF
  enforcement", "Clear all learned patterns", "Clear all block log entries",
  remove-whitelist-IP, remove-rule and add-exception all executed on a single
  unguarded click; likewise delete-status-note and delete-scheduled-action on
  Vendor Onboarding, deactivate/activate user, and purge-pending-rescores on
  Admin -> SRS. On Vendor SRS Details, the "Un-score" button was supposed to
  clear the field before submitting and did not, so it silently re-saved the
  existing custom score instead of removing it. Also restored: the double-submit
  guard on the user create and edit forms, the broken-image fallback on the SRS
  vendor list, and the click guards that stop ticking a row checkbox from also
  expanding the row (Breach Alerts, Cyber To-Do, Vendor SRS list, Fourth-Party
  Risk, Vendor Onboarding). Handlers now use the app's existing
  data-attribute delegation in `app/js/event-handlers.js`; three hooks it does
  not implement live in a new `includes/csp_behaviors.php`. The lockdown
  confirmations that interpolate an IP address or request URI are now plain HTML
  attributes rather than PHP echoed into a JavaScript string inside an HTML
  attribute, removing a nested-context escaping hazard.
- **GRC filter dropdowns, confirmation prompts, and the Add Evidence form did
  nothing.** Seventeen inline `onchange` / `onclick` attributes across the GRC
  pages were dead code: the Content-Security-Policy is `script-src 'self'` plus
  a nonce, with no `unsafe-inline`, so the browser never ran an inline event
  handler. Three consequences, in increasing order of seriousness. Filter
  dropdowns on Policies, Controls, Tasks and the Gaps assessment picker did not
  apply on selection, so a filter only took effect if you also clicked the
  Filter button. The "Remove mapping" and "Unlink evidence" buttons on Controls
  and the "Delete" button on Tasks were meant to ask for confirmation first and
  never did, so those destructive actions went through on a single click with no
  prompt. And the "+ New Evidence" button on Controls, which toggles the create
  form open, did nothing at all, leaving that form unreachable. All seventeen
  are now wired from the pages' nonced script blocks, including the print button
  in the audit HTML export, which is a standalone document but is served from
  the same response and so is covered by the same policy. The two confirmation
  prompts that were hardcoded English strings are now translated.
- **Automatic SRS rescoring starved lower tiers on large tenants.** The hourly
  rescore cron asks `SRSService::getVendorsNeedingRescore()` for a batch, but
  that method applied its `LIMIT` (batch size) to a strictly tier-ordered
  candidate list *before* deciding which rows were actually due, then filtered
  due-ness in PHP. On a large fleet the batch could fill entirely with
  not-yet-due Tier 1 vendors (they sort ahead of every lower tier regardless of
  due date); all of them were then discarded as "not due," the job logged
  "No vendors require rescoring," and genuinely-overdue Tier 2 / Tier 3 vendors -
  which sort after every Tier 1 row - were never fetched. The effect was a small
  set of correctly-tiered, active vendors stuck on "Needs Rescore" indefinitely
  while the rest of the fleet stayed current. Due-ness is now computed in SQL
  (per-tier `DATE_SUB` interval) before the `LIMIT`, so the batch can only ever
  contain vendors that are genuinely due and lower tiers can no longer be crowded
  out. The PHP `needsRescore()` pass is retained as defense in depth.
- **Shadow SaaS "Risk Type" filter matched only single-value rows.** `risk_type`
  is stored as a `"; "`-separated list (Grip writes `implode('; ', ...)`, as does
  the CSV import), but the filter built its `LIKE` patterns with a bare `;` and no
  space (`%;Type;%`, `%;Type`). Those never matched the stored `"; Type"` text, so
  selecting a risk type only returned rows where that type was the first or only
  element - to the user the filter looked like it did nothing. The query now
  normalizes the separators (`REPLACE`) and wraps the value in `;` before a single
  delimited `LIKE`, so any element in a multi-value list matches regardless of
  spacing. The CSV export honors the same corrected filter.
- **Recreating the database volume alone left the install broken.** `.passwords`
  lives in the `mariadb_data` volume, while `config.php` and `.sensitive` live in
  `persistent_data`. Destroying the database volume without also destroying the
  persistent one regenerated every credential, so `config.php` pointed at a
  database user the new database had never created (`Access denied for user
  'tprm_user'`) and `.sensitive` advertised an admin password the new database
  had never hashed. The entrypoint now detects a fresh database beside a
  surviving `/persistent` and seeds the new database with the credentials
  `config.php` already carries - keeping the existing encryption key, so data
  already encrypted under it stays readable - rather than rewriting a config it
  did not author. The admin password cannot be recovered from `config.php`, so it
  is regenerated and `.sensitive` is rewritten to match, with the previous file
  preserved as `.sensitive.previous`. Seeding and the credential rewrite now key
  off one `DB_EXISTS` check, so they cannot disagree. A plain restart still
  rewrites nothing.
- **Login was impossible over plain HTTP from another machine.** The session
  cookie was always sent as `__Host-tprm_session` with the `Secure` attribute,
  regardless of the request's scheme. Browsers refuse to store a `Secure` cookie
  (and reject a `__Host-` prefixed one outright) unless it arrives over an HTTPS
  origin, so a browser pointed at `http://<server-ip>:8080` kept no session at
  all; the CSRF check on the login form then failed and the correct admin
  password was rejected with "Invalid request. Please try again." It worked from
  the server itself only because browsers treat `localhost` as a trustworthy
  origin. `Session` now detects whether the request actually is HTTPS - directly,
  by port, or via `X-Forwarded-Proto` from a TLS-terminating reverse proxy - and
  only then asks for `Secure` and the `__Host-` prefix, dropping the prefix
  otherwise. Cookies remain hardened (`Secure`, `__Host-`, `HttpOnly`,
  `SameSite=Strict`) on every HTTPS deployment, including behind the nginx
  configuration the installer writes. No configuration change is required.
- **`setup_docker_install.sh` could never complete on a fresh machine.** The
  installer ran `docker compose build`, but the `Dockerfile` overlays files from
  `persistent/php_patches` and `persistent/icons`, neither of which is published
  in this repository. Every fresh install died with
  `"/persistent/icons": not found`. The installer now pulls the published
  application image (`docker pull` + `docker compose up -d --no-build`) instead
  of building it, which is also considerably faster. Nothing is compiled locally.
- **`setup_docker_install.sh` installed the wrong branch.** The copy of the
  script on the `2.6.2` branch cloned `master` and deployed the stable v2.6.1
  image, so the documented `-/raw/2.6.2/...` bootstrap URL never produced a
  v2.6.2 install. The branch is now a variable (`BRANCH`, default `2.6.2`,
  overridable with `FAIRTPRM_BRANCH`), and repository updates reset to that
  branch rather than to `origin/master`.
- **`setup_docker_install.sh` refused to run on Ubuntu 26.04.** The release gate
  hard-failed on anything other than 22.04/24.04, so the current Ubuntu LTS was
  rejected outright. 26.04 is now a supported release, unrecognized releases warn
  and continue instead of aborting, and the Docker apt repository falls back to
  the newest published codename when Docker has not built packages for the
  running release yet.
- **`setup_docker_install.sh` reported build failures as success.** A failing
  build was piped into `tee`, so `set -e` aborted the script before the
  `PIPESTATUS` check could run: the `[FAIL]` diagnostic was unreachable and the
  installer exited with no explanation. Failures of the image fetch and the
  container start are now reported explicitly.
- **`setup_docker_install.sh` printed an unreachable URL.** The finish banner
  advertised `http://<server-ip>:8080`, but Compose publishes port 8080 on
  `127.0.0.1` only. It now prints the correct URL together with the SSH-tunnel
  command needed to reach it from another machine. The credentials box borders
  also line up again. Port 8080 can now also be published to the network
  outright (`--expose network`), which is what most people wanted.
- **`setup_docker_install.sh` could print an admin password that did not work.**
  The password is written to `.sensitive` in the `persistent_data` volume, while
  the bcrypt hash it must match lives in the `users` table in `mariadb_data`.
  Changing the password in the UI, or recreating one volume without the other,
  leaves the file stale, and the installer reprinted it as though it were
  current. The installer now verifies the password against the database and, on
  a mismatch, prints a reset recipe rather than a stale credential.
- **README: the "forgot the admin password" recipe could not run.** It called
  `php -r` on the host, which has no PHP under a Docker install. The recipe now
  runs inside the container.
- **Subprocessors: editing name/domain/country/linked-vendor/service/data failed.**
  Saving an edit on the vendor onboarding **Subprocessors** tab returned "Failed to
  update subprocessor" and persisted nothing. The edit API passed a positional (`?`)
  WHERE clause to `Database::update()`, which builds its SET clause with named
  (`:col`) placeholders; PDO rejects the mix with "Invalid parameter number: mixed
  named and positional parameters." The WHERE now uses a named placeholder, matching
  the convention used by every other `update()` caller.
- **Fresh-install schema: onboarding role-gating columns were missing.** On a brand-new
  database, `assessment_questions.visible_roles` / `editable_roles` were added "AFTER
  include_in_minimal" before that column was created, so the ALTERs failed and the
  columns were absent on fresh v2.6.2 installs. `include_in_minimal` is now added before
  the columns that reference it. (Idempotent; existing installs are unaffected.)
- **FairSRS false positives reduced.** The Shodan-based security rating no longer
  reports "Server Version Disclosed" for managed-edge `Server` headers the vendor
  cannot change (e.g. AWS ELB's `awselb/2.0`, Cloudflare, CloudFront). It drops all
  findings for RFC1918 / reserved IPs, which are not routable from the Internet. And
  it discards CVEs attributed to multi-tenant CDN edges (Cloudflare, CloudFront,
  Akamai, Fastly, Imperva, Sucuri, StackPath), where Shodan fingerprints the shared
  edge fleet rather than the vendor's origin. Single-tenant load balancers (awselb,
  bigip) still keep their proxied-port findings for triage.
- **FairSRS: infrastructure-mitigated CVEs on managed-cloud hosts.** On enterprise-
  cloud (AWS / Azure / GCP / etc.) and managed-edge hosts, a curated set of
  version-inference / edge-mitigated CVEs (HTTP/2 DoS family including Rapid Reset
  CVE-2023-44487 and the HTTP/2 Bomb CVE-2026-49975, Slowloris, the nginx-resolver
  off-by-one CVE-2021-23017, and ALPACA CVE-2021-3618) is no longer counted, since
  the provider patches or mitigates them at the platform layer or they require
  preconditions a managed host does not expose. Genuinely origin-exploitable CVEs on
  the same host are kept. The list is extendable at runtime via the app_config key
  `shodan_infra_mitigated_cves` (JSON array of CVE IDs).
- **Grip rosters silently blanked on API timeouts.** In Local mode a per-app roster
  was deleted *before* its re-fetch, so a Grip API timeout mid-sync left the app
  with an empty roster (and a full hydration could blank hundreds of apps). Rosters
  are now fetched first and replaced atomically, and a hard fetch failure preserves
  the existing rows.
- **Scheduled-action email link** now deep-links to the vendor's Action Plan tab.
- **Grip SaaS users page**: the Dashboard nav link rendered the raw translation key
  `chrome.dashboard` instead of a localized label; the key is now defined in all 8
  locales.
- Custom Data badge rendering and the vendor-srs-list View Score / View Vendor links.
- **Custom onboarding field values silently failed to save** while the UI reported
  success. When a vendor had no onboarding assessment (or only one for a different
  onboarding template), the save path created a holder against the lowest-id
  onboarding template, which did not contain the edited custom questions, so every
  write found no target and persisted nothing - yet "Custom data updated
  successfully" was still shown. Saves are now anchored to each field's own
  template_id (a holder is ensured per template), and success is reported only when
  at least one value is actually written.
- **Assessment PDF: a conditional question no longer shows when its controlling
  question is unanswered.** A question gated on a multi-select answer (e.g. "Other
  AI Providers", shown only when the AI-providers question includes "Others") was
  always visible, because multi-select parents were never registered as the
  controller that drives dependent visibility. They now gate the dependent's
  show/hide the same way single-choice parents do.
- **Assessment Excel: section-header bars now match the admin "Header Color".** The
  workbook read an unpopulated `$theme` global and always fell back to the default
  teal; it now reads the application-wide `header_color` setting directly, so the
  section bars use the configured brand color (the fillable PDF already honored it).
- **FAIR analysis: "Failed to save analysis" once an encrypted field grew large.**
  The analysis save encrypts each free-text field before storing it, and base64 +
  IV/HMAC inflate the value ~1.35x. A large field (e.g. a ~48 KB+ `configuration_data`
  paste) then exceeded its `TEXT` column's 64 KB limit and, under
  `STRICT_TRANS_TABLES`, aborted the entire save. The 30 encrypted content columns
  on `tprm_results` are widened from `TEXT` (64 KB) to `MEDIUMTEXT` (16 MB). The
  migration is idempotent and non-lossy -- widening preserves every existing value
  (verified by a byte-for-byte content hash across a down/up cycle).

### Security

- **Only a Super Administrator can now manage administrator accounts.** An
  administrator account is any user with the Administrator or Super
  Administrator setting, or in the Administrator group. Before, any
  administrator could act on another administrator who was not a super
  administrator: edit their details or reset their password, change their
  groups (including removing the Administrator group), deactivate, delete or
  impersonate them. An administrator could also create new administrators by
  importing users with `administrator` in the groups column, or by mapping an
  identity provider group to the Administrator role under SAML. All of these
  now require a Super Administrator, and the server enforces it. Ordinary
  administrators still manage every other user and can still edit their own
  name, email and password. A user import that asks for the Administrator
  group still creates the user, but skips that group and says so in the
  results. On the Users page, administrator rows no longer show Edit, Groups,
  Impersonate, Deactivate or Delete to an administrator who is not a super
  administrator, and the Administrator checkbox in the Groups dialog is
  disabled for them.

- **Auditors are now read-only on Vendor Assessments on the server, not just
  in the page.** The Vendor Assessments page hid the New Assessment, Delete
  and Resend controls from auditors, but the server still accepted those
  actions. An auditor who sent the request directly could delete or resend
  any assessment, or create a new vendor plus an assessment (which emails
  the vendor a questionnaire link). The page now refuses every create,
  delete and resend from a user in the Auditor group with HTTP 403 and an
  "Auditors have read-only access to assessments" message, in all eight
  languages. Auditors can still view and download every assessment.
  Administrators, Cyber TPRM, Procurement and stakeholders are unaffected.
- **Assessment template builder casts numeric output to integers.** The admin
  template editor printed the template id (in the hidden form field and the
  builder's `templateId` script variable) and the linked-assessment count
  without a cast. Both come from the database as integers, not from the
  request, so nothing was exploitable; they are now cast with `(int)` so the
  output stays numeric even if a value's source changes.
- **ClamAV updated to 1.4.6.** The v2.6.2 image runs ClamAV 1.4.6 (was 1.4.3
  in the v2.6.1 base), which fixes twelve file-parser memory-safety flaws
  (CVE-2026-20213, -20214, -20215, -20216, -20217, -20243, -20244, -20339,
  -20345, -20346, -20347, -20348) that a crafted upload could use to crash the
  virus scanner. Containers upgraded in place from the admin Version page keep
  their existing ClamAV; recreate them from the v2.6.2 image.
- **Runtime components updated to current security releases.** The v2.6.2
  image build applies all pending Debian and PHP package updates on top of
  the v2.6.1 base, so the image now runs PHP 8.5.14 (was 8.5.6; 8.5.12 fixed
  the two unauthenticated remote code execution flaws CVE-2026-109618 and
  CVE-2026-109619, "PHP2Shell", released 2026-10-21), Apache
  2.4.72 (was 2.4.67; Debian's 2.4.72-1~deb12u1 since the 2026-12-18
  rebuild), OpenSSL 3.0.22 (was 3.0.19) and MariaDB 10.11.19 (was
  10.11.14), along with current Debian security revisions of glibc, curl,
  libxml2, Perl, sudo and the other base packages. These updates were picked
  up by rebuilds and were not recorded here before. Containers upgraded in
  place from the admin Version page keep their existing OS packages; pull the
  v2.6.2 image and recreate the container to get them.
- **The GRC policy page no longer references an external TinyMCE CDN script.**
  `grc-policies.php` loaded TinyMCE 6 from `cdn.tiny.cloud`, which the
  Content-Security-Policy (`script-src 'self'` plus a nonce) always blocked, so
  the rich editor never ran and policies were already edited in a plain
  textarea and displayed escaped. The dead script tag and its never-executed
  `tinymce.init()` block are removed; editing and display behave exactly as
  before. This also resolves a dependency-scanner report
  (GHSA-mh5m-5hw4-5c69, TinyMCE nested-SVG sanitizer bypass) that named this
  page as loading the vulnerable editor. The vendored TinyMCE copy is now used
  only by the administrator-only email template editor.
- **The hand-vendored PHPMailer 5.2.9 is replaced with the maintained Composer
  package (6.x) and removed from the image.** The old bundled copy carried the
  CVE-2016-10033 / CVE-2016-10045 mail-transport remote-code-execution flaw
  (GHSA-5f37-gxvh-23v6, on the CISA Known Exploited Vulnerabilities list). That
  RCE is only reachable through the `mail()`/sendmail transport with an
  attacker-influenced envelope sender; this application only ever uses the SMTP
  transport and never sets the envelope sender, so it was not exploitable here.
  Even so, the ancient library is now pulled from Composer (`phpmailer/phpmailer`
  6.x) and the bundled `app/template/site/bat/phpmailer` directory is deleted at
  build time, so the vulnerable code no longer ships at all. `EmailService` loads
  the library through the Composer autoloader; its SMTP send path is unchanged
  (verified by an end-to-end test send), and when the configured encryption is
  "none" opportunistic STARTTLS is left off to preserve the previous behavior.
- **A stakeholder could no longer be shown another vendor's FAIR financials by
  name.** The vendor detailed-summary report and the vendor onboarding FAIR tab
  looked up FAIR analysis results by the vendor's (user-settable) name, so a
  stakeholder who named their own onboarding request after another vendor could
  read that vendor's confidential ALE, loss magnitudes, recommended liability and
  cyber-insurance figures. The FAIR panel is now suppressed for stakeholder-scoped
  viewers on both `vendor-detailed-summary.php` and `vendor-onboarding.php`
  (`?tab=fair` no longer activates and the data is not fetched); roles already
  authorized to see every vendor's FAIR analysis are unaffected.
- **Assessment creation is now scoped to vendors the caller owns.** The vendor
  assessment creation handler validated only the target request's status, not
  ownership, so a stakeholder could create an assessment against any vendor and
  read prior responses or overwrite records. Creation now requires the caller to
  be a reviewer (administrator or Cyber TPRM) or the creator / linked stakeholder
  of the target request, on both the onboarding and standard template paths. The
  vendor picker and preselect are scoped to the stakeholder's own vendors, and the
  prior-answer prefill no longer falls back to a global email match when a request
  is specified (which could otherwise copy another vendor's answers).
- **TOTP second-factor lockout can no longer be reset by re-entering the
  password.** `login()` cleared the failed-attempt counter and lockout on a
  correct password before the TOTP step completed, so an attacker who already had
  the password could reset the lockout between code guesses and brute-force the
  six-digit factor. The counter is now cleared only once authentication is fully
  complete (non-2FA login, or a correct TOTP code), so the lockout applies across
  the whole login, password and TOTP attempts together.
- **dompdf updated from 3.1.5 to 3.1.6, closing six advisories.**
  `GHSA-8hg6-c449-896m`, `GHSA-f5gf-2cj8-52g2`, `GHSA-7x2p-4jvh-6384` and
  `GHSA-wvh6-f5jh-8gw4` (CVSS 7.5) plus `GHSA-cx96-42px-69fm` and
  `GHSA-j8qw-6jw8-r297` (CVSS 6.3) all had fixes in 3.1.6. This was worth
  treating as reachable rather than theoretical: the PDF export paths
  (`download-pdf.php`, `api/grc-assessment-report.php`) render app-generated
  HTML that embeds vendor- and assessment-supplied text, so partially
  attacker-influenced content does reach the renderer. Same major version, no
  API change. `vendor/` comes from the base image rather than being built here,
  so the upgrade runs as a `composer update dompdf/dompdf` inside the existing
  Dockerfile layer; no new layer is added. Verified in a built image: composer
  reports "No security vulnerability advisories found", and dompdf still renders
  a valid PDF.
- **Vendor favicons are never served as SVG.** `api/vendor-favicon.php` returns a
  BLOB fetched from the vendor's own domain by `FaviconService::fetchFavicon()`,
  and its MIME allowlist included `image/svg+xml`. SVG is an active content
  type, so a malicious or compromised vendor site could have supplied an SVG
  carrying `<script>` that was then replayed from this application's origin as
  stored XSS. The app CSP (`script-src 'self' 'nonce-...'`) did block execution,
  but that made CSP the single point of failure for the whole path. SVG and the
  other markup types are now refused outright and degrade to the existing 1x1
  transparent PNG placeholder, and every favicon response carries
  `X-Content-Type-Options: nosniff` so a raster response cannot be sniffed back
  into markup. PNG, ICO, GIF, JPEG and WebP are unaffected.
- **Removed a well-known example password hash from the reference schema files.**
  `includes/schema/master_schema.sql` and `includes/schema/schema_sqlite.sql`
  seeded the admin row with a bcrypt hash that is published verbatim in the PHP
  `password_hash()` documentation and appears in default-credential wordlists,
  under a comment claiming the password was `Admin@123` (it was not; the hash
  verifies against `password`). No deployment was ever exposed by this: both
  files are unreferenced reference copies, they are not web reachable, and the
  live seeding path is `init-db/00-master_schema.sql`, where `entrypoint.sh`
  substitutes `CHANGEME_ADMIN_HASH` with a bcrypt of a randomly generated
  per-install password written to `/persistent/config/.sensitive`. The stale
  hash and its misleading comment are nonetheless a trap for anyone who later
  mistakes these files for the live schema, and they made every credential scan
  report a critical finding. Both now carry the same `CHANGEME_ADMIN_HASH`
  placeholder as the real schema, with a comment stating plainly where seeding
  actually happens. No functional change; the generated-password install path is
  untouched.
- **Deleted the stock Debian Apache default page from the repository.**
  `web/index.html` was the 368-line "Apache2 Debian Default Page" that ships in
  the base OS package. Nothing referenced it, and it was already excluded from
  the built image, so it existed only as a permanent gap in the staging drift
  check and as a recurring pair of `plaintext-http-link` findings in every
  security scan (its `http://` links point at httpd.apache.org and
  bugs.debian.org documentation). Removing it clears both findings at the source
  and closes the drift gap. No runtime effect: the image never contained it, and
  `/` continues to resolve through `index.php` to the login redirect. Note the
  unrelated zero-byte `sql_updates/index.html`, which exists to suppress
  directory listing, is deliberately kept.
- **Admin section handlers** refuse direct web access (must be dispatched via
  `admin.php`).
- **BOLA/IDOR remediation** across object-access paths, plus OS package updates.
- **TOTP verification is now rate limited.** The second-factor step previously
  had no throttle of any kind: an attacker who already held a valid password
  could guess the six-digit code without limit. `Auth::verifyTOTP()` now honors
  `account_locked_until` before checking a code, counts each failure against the
  same budget as a bad password (`auth.max_login_attempts` /
  `auth.lockout_duration`, 5 attempts / 30 minutes by default), and clears the
  counter on success. No schema change - it reuses the existing
  `failed_login_attempts` and `account_locked_until` columns.
- **Content-Security-Policy `script-src` no longer allowlists bare Google
  origins.** Allowlisting `https://www.google.com` and `https://www.gstatic.com`
  wholesale is a known CSP bypass, since those hosts serve JSONP callback
  endpoints and legacy AngularJS builds that turn any HTML injection into script
  execution. The policy now scopes them to the paths actually loaded -
  `https://www.google.com/recaptcha/`, `https://www.gstatic.com/recaptcha/` and
  `https://maps.google.com/maps/api/` - so reCAPTCHA and Maps keep working
  without granting the bypass. `frame-src` is likewise narrowed to
  `https://www.google.com/recaptcha/`.
- **`.sql` files are no longer fetchable over HTTP.** `/init-db/` and
  `/migrations/` shipped inside the docroot without a deny rule, so the full
  database schema could be retrieved anonymously. A new
  `zz-fairtprm-sql-deny.conf` denies both directories and adds a blanket
  `<FilesMatch "\.sql$">` deny across the docroot. Schema and migration files
  still reach the database from inside the container (entrypoint seeding) and
  through the admin backup/update pages, which read them server-side.
- **Removed a stale, unauthenticated copy of the SQL-update page from the
  docroot.** `web/updates.php` was a fork of `includes/admin/updates.php`
  carrying the same `.sql` upload / apply / delete handlers but none of the
  `ADMIN_DISPATCH` guard, leaving an unauthenticated SQL handler in the webroot.
  Nothing referenced it - `admin.php` dispatches the guarded copy from
  `includes/admin/` - so it is deleted from the image as well as the tree.

## [2.6.1] - 2026-06-17

> **Later additions within 2.6.1 (2026-06-21)**
>
> **Added**
> - **Hero Shadow SaaS Integration**: New **HERO Security** provider for the Shadow SaaS list, parallel to Grip and **mutually exclusive** with it (enabling one disables the other). OAuth 2.0 client-credentials auth, cursor pagination, and per-vendor discovery via `HeroService` and the `shadow_saas_hero_*` mirror tables. Each vendor projects into the shared Shadow SaaS list with a **1–5 risk score** derived from its worst open HERO issue, a **Relationship Manager** (the vendor's highest-email-activity contact), a **Number of Users** count, and a Risk Type summary. Admin → Shadow SaaS gains a **Hero** tab and a HERO Security Connection card; the bundled HERO OpenAPI spec is included for reference.
> - **Shared Scheduled Rehydration as a real cron job**: The Shadow SaaS rehydration schedule is now an editable cron expression installed into the system scheduler automatically (single source of truth in `includes/cron-jobs.php`, shared by `scheduler.php` and `sync-crontab.php`). It is shared by whichever provider (Grip or Hero) is enabled, with a live plain-English schedule summary.
> - **Stop/Abort running sync**: The Last Sync card shows a **Stop Sync** button while a sync is running; it cooperatively cancels the run (Grip or Hero) and releases its lock.
> - **Config-file local-login override**: `auth.local_login_enabled` in `config.php` is a no-SQL break-glass control that takes precedence over the database toggle, plus a matching **Allow local login** checkbox on Admin → SAML.
>
> **Changed**
> - **Shadow SaaS risk scores are stored 1–5** in the database for both providers (Grip now buckets its 0–100 API score at write time via an idempotent migration; Hero derives 1–5 from issue severity) rather than converting only at render.
> - **HERO rate-limit pacing**: the Hero sync paces per-vendor requests (~1.1s) and honours `Retry-After` with backoff to stay within HERO's ~60 requests/minute account-wide limit; per-vendor users are sampled first-page-only to keep a full refresh tractable.
> - **Documentation**: renamed the *Grip Security Integration* section to **Grip Shadow SaaS Integration** and added a **Hero Shadow SaaS Integration** section (TOC, nav, glossary, FAQ).
>
> **Fixed**
> - **Scheduled Rehydration was orphaned**: it previously only rendered a copy-paste crontab hint and was never installed, so the schedule did nothing (only *Run Now* worked). It is now registered with the entrypoint and runs on the configured schedule.
> - **Shadow SaaS admin tab no longer resets**: Save/Test/Run Now keep the admin on the current provider tab instead of bouncing back to Grip.
>
> **Security**
> - **API documentation locked down**: `/api/v2/swagger`, `/api/v2/openapi`, and `/api/v2/postman` were publicly accessible and now require an authenticated **admin session or a valid API token**. The bundled Grip/Hero OpenAPI & Postman files are served only through the admin-gated `reference-doc.php`; direct access to the static `app/*-reference/` files is denied (`.htaccess` + Apache).

> **Later additions within 2.6.1 (2026-06-20)**
>
> **Added**
> - **Phone question type**: Template Builder field with a country-code + flag selector (US first, then alphabetical) that normalises any input to canonical E.164 (e.g. `+13144445544`). The default Vendor Onboarding Request form's primary contact phone and the assessment submitter-attestation phone now use it.
> - **VAT question type**: EU VAT field requiring double entry (typo guard), stored canonical (e.g. `DE123456789`), with free live validation against the official EU **VIES** service (advisory — saved even when unverifiable, with a clear notice). On a confirmed number an info (ⓘ) button opens a modal with the registered company name/address. The VIES call uses a generous timeout with one retry and distinguishes "temporarily unavailable" from "not valid".
> - **`vat_number` vendor field**: New column on `vendor_onboarding_requests` (idempotent migration + `field_references` seed), shown on the vendor page; mappable from a VAT question (auto-selected when the VAT type is chosen). An **"+ Add VAT"** button appears when none is on file.
> - **Vendor quick search by VAT** (column-guarded), and **large database backup/restore** support (multi-GB dumps and ~1 GB rows).
> - **Procurement Onboarding scoring banner**: when *Procurement Onboarding = No*, a banner notes that automated vendor scoring is disabled until it is completed — on the vendor page and beneath the assessment question, toggling live.
>
> **Changed**
> - **Assessment submit** now validates that all required questions are answered *before* prompting for the submitter attestation (new `validate_only` preflight), so a missing field no longer forces re-entering attestation.
> - **Quick vendor search ranking**: direct vendor name/domain/VAT matches are surfaced ahead of rows matched only via a shared stakeholder email — fixing a case where a stakeholder email on the org's own domain matched ~all vendors and buried the searched vendor past `LIMIT 10`.
> - **Large-restore tuning**: MariaDB `max_allowed_packet` 1G, larger redo log and network timeouts; PHP upload/post limits and Apache request timeout raised; backup/restore no longer abort on the default execution-time/memory limits.
>
> **Fixed**
> - **Intermittent assessment autosave "Error saving"**: the per-request CSRF token rotation raced with concurrent autosaves, occasionally rejecting an in-flight request with a stale-token 403.
>
> **Security**
> - The high-frequency, UUID-authenticated assessment AJAX endpoints (autosave, batch-save, file upload) now **validate the CSRF token without rotating it** (stable per-session token) to remove the concurrency race; the token remains secret, per-session, and required. (Other endpoints still rotate per request.)
> - VIES lookups contact only the fixed EU host (no user-controlled URL — no SSRF), with strict EU-VAT format validation and a per-session rate limit.

### Added
- **Procurement Cyber Status**: New Procurement → Cyber Status page listing every vendor whose onboarding status is *In Review* or *AI Review*, with a per-vendor procurement update history (5 most recent, paginated).
- **"AI Review" Onboarding Status**: New `ai_review` status for vendors whose services use AI. Entered via a **Force AI Review** link shown next to the *Services Use AI* toggle on the vendor onboarding page (cyber_tprm/admin only).
- **Combined "Review" Pill**: The vendor onboarding list's *In Review* pill is now **Review**, showing both *In Review* and *AI Review* vendors in one view.
- **Provide Procurement with Update**: cyber_tprm/administrators can multi-select vendors (from the onboarding list under the Review pill, or from the Cyber Status page) and record a dated procurement update — with an optional status change applied in the same action. The modal stays open until explicitly closed.
- **Status Notes Pill**: A "Status Notes" pill next to each vendor name shows the update count and opens a read-only viewer of the 5 most recent notes (date, author, status, text). Visible to stakeholders for their own assigned vendors.
- **Procurement Update Email Digest**: Configurable digest (Enable + Procurement Recipients) in Admin → Email Settings → Procurement, with a weekly cron (`cron/procurement-digest.php`) and a **Send digest now** button. Mirrors the breach/cyber alert recipient model.
- **Assessment Pre-Fill from Prior Answers**: When a vendor receives a new assessment, it is automatically pre-populated with the responses from their most recent prior assessment, so vendors only update what has changed instead of re-answering from scratch.
- **Inline WAF Disable/Enable on Email Templates**: Each email template tab (Vendor, Stakeholder, Procurement, GRC, Breach/Cyber Alerts) now shows a helper banner with the current WAF status and one-click **Disable WAF** / **Enable WAF** buttons (CSRF-protected and audited) — an escape hatch if a WAF content rule ever blocks a template save.

### Internationalization
- **Full-App Multi-Language UI**: Complete interface localization across every page in 8 languages — English, Spanish, French, Italian, Portuguese, Ukrainian, Hindi, and Simplified Chinese — via a lightweight `t()` translation helper backed by per-language string catalogs (`includes/i18n/`).
- **Per-User Language Preference**: Each user selects their interface language from their profile (`users.preferred_language`); administrators set the system default and the set of offered languages (`default_language`, `enabled_languages`).
- **Assessment Content Translation**: Vendor assessment questionnaires use browser-native translation, backed by a cached machine-translation layer (`assessment_translations`) keyed by a SHA-256 source hash so cached strings invalidate automatically when the source text changes.

### Fixed
- **Docker Image Manifest Compatibility**: The published image is now a single Docker schema-2 manifest (built with `--provenance=false --sbom=false`) instead of a BuildKit OCI image index. The in-app upgrader (`admin.php?section=version`) on deployed v2.5.x/v2.6.x containers can again resolve the tag instead of failing with *"Could not fetch manifest from registry"*.
- **Default Email Template Duplication**: De-duplicate generic (branding-aware) email templates on upgraded instances where the NULL-distinct unique index allowed explicit-id `INSERT IGNORE` to seed a second copy.
- **Email Template Save Blocked by WAF (403)**: Saving an email template (`admin.php?section=email`) was denied by the ModSecurity SSTI rule (`400026`) because it matched the `{{placeholder}}` markers in the body. The admin exemption never fired — it tested `REQUEST_URI`, which includes the `?section=email` query string, so `@streq /admin.php` never matched. The exemption now matches `REQUEST_FILENAME` (path only) and also covers the XSS POST-body rule (`400031`), so HTML/`{{placeholder}}` template content saves correctly; SQLi/RCE body detection remains active. The scanner config regenerates from source on container start, so the fix applies on restart.

### Security
- **WAF Whitelisting**: New page and API endpoints (`procurement-cyber-status.php`, `api/procurement-update-save.php`, `api/procurement-notes-list.php`) added to the positive-security allowlist, with a targeted SSTI-rule exemption for the free-text procurement update field.
- All new client-side behavior uses nonce'd scripts and `addEventListener`/data-attribute delegation (CSP compliant), with rotating CSRF tokens on every AJAX call.

## [2.6.0] - 2026-05-16

### Added
- **SAML 2.0 Single Sign-On**: SP-initiated login, ACS, SP metadata, and Single Logout built on the `onelogin/php-saml` library, with an admin configuration panel, IdP group→ACL mappings, and break-glass local login. SAML is off by default.
- **Positive-Security WAF (Lockdown)**: ModSecurity-backed allowlist of permitted paths/prefixes generated from `LockdownService`, with learning and enforcing modes and an admin Block Log.

### Changed
- **Consolidated Database Schema**: A single authoritative, idempotent `sql_updates/v2.6.1.sql` (compatible with both MySQL and MariaDB) replaces the per-version migration chain; the master schema seeds hardened defaults for fresh installs.
- **Hardened Secure Defaults**: SAML disabled, local login enabled with break-glass, and the WAF shipped in a safe default mode.

## [2.5.8] - 2026-04-18

### Security
- **CSP & Cross-Origin Headers**: Added Content-Security-Policy with per-request nonces plus Cross-Origin-Opener-Policy and Cross-Origin-Resource-Policy (same-origin); stripped PHP-fingerprint cache headers.
- **Dependency & Fingerprint Hardening**: Upgraded bundled jQuery 3.2.1 → 3.7.1 (CVE-2019-11358); scrubbed Bootstrap/Popper/Select2/Lightgallery fingerprint banners; locked the `/app/template/` tree and blocked theme demo pages.
- **Authentication Hardening**: PHP-layer login throttling with hybrid (user, IP) account lockout, branded lockout pages, and a paginated Block Log sourced from `audit_log`.
- **Injection & Access Control**: CSRF now returns 403 on a missing token (not just a wrong one); BFLA role checks enforced on POST handlers; DOM-XSS sinks reject `javascript:`/`data:`/`vbscript:` URLs; `data-action` dispatch gated by an allowlist; unknown HTTP methods rejected to close verb-tampering.
- **Apache & Image Hardening**: Anti-fingerprinting/path-enumeration Apache config, removal of the default Debian index, setup script relocated out of the webroot, and the Docker image squashed to a single filesystem layer.

### Fixed
- ModSecurity SSTI rule no longer blocks email template updates; fixed CSRF token desync on assessment actions; the email recipients modal no longer closes on overlay click; inline `onclick` handlers replaced with `addEventListener` for CSP compliance; AI/GRC tasks moved to a background queue so they no longer block web users.

## [2.5.5] - 2026-03-14

### Changed
- **All-in-One Docker Image**: Single-container architecture (Apache2 + PHP 8.5 + MariaDB) with auto-generated credentials, persistent config/branding via bind mount, and a named volume for MariaDB data.
- **New Entrypoint**: Handles the full lifecycle — MariaDB init, password generation, config injection, schema seeding, and SQL migration application.
- **PHP 8.5 Upgrade**: Upgraded from PHP 8.3 to PHP 8.5, with an app-local PHP hardening ini symlinked into conf.d.
- **Multi-Tenant Setup Script**: New `setup` script for isolated tenant deployments with unique ports and Docker subnets.

## [2.5.4] - 2026-02-14

### Added
- **Modernized FAIR Analysis & Results**: Sidebar navigation, top bar, compact grid layout, vendor enrichment on typeahead selection, and a single `api/enrich-fair-vendor.php` call that gathers SRS scores, technologies, documents, and Shodan findings.
- **Combined Scoring with Custom Score Support**: Unified score display across all pages averaging UpGuard, Shodan, and an optional manual Custom score (Admin → SRS → Custom Scoring).
- **Assessment Workflow Rules Engine**: Auto-create follow-up assessments when conditions are met (e.g., onboarding completed and *Uses AI = Yes* → create an AI Risk Assessment).

### Fixed
- Filtered stale Shodan port data past a configurable freshness window; corrected SSLv2/SSLv3 disabled-protocol detection; hardened typeahead search against a missing `custom_score` column.

## [2.5.3] - 2026-01-17

### Added
- **Web-Based Version Upgrades**: Admin → Maintenance → Version page applies upgrades with an automatic pre-upgrade database backup; archive-based (CSV manifest + tar.gz) so no git dependency is required on production servers.
- **Background Rescoring (Cron Mode)**: Optional cron-based UpGuard/Shodan scoring with an on-demand rescore queue, lock-file protection, and AJAX status polling.

## [2.5.2] - 2025-12-20

### Added
- **Contract Expiry Notifications**: Cron-driven procurement reminders with configurable warning windows, auto-created case-management entries, and customizable email templates.
- **Audit Logging & Activity Log**: Comprehensive old/new-value audit trail across vendor, assessment, FAIR, case, document, and admin actions, with a filterable, paginated, CSV-exportable Activity Log.
- **Vendor Documents & Annual Reviews**: Encrypted document storage with expiration monitoring, and automated annual review cycles with 30-day / due / overdue reminders.

## [2.5.1] - 2025-11-22

### Added
- **4th Party Risk**: Technology inventory and supply-chain concentration analysis — search by vendor to see detected technologies or by technology to see blast radius across all vendors.
- **CVE Search**: Severity-filtered, sortable CVE search with NVD links, automatic technology/CVE extraction from existing Shodan scan data (no extra API calls), and CSV export across all views.

## [2.5.0] - 2025-10-25

### Added
- **Vendor Dashboard**: Converted the vendor onboarding page to a card-based read-only dashboard with single-button inline editing and assessment-to-vendor field sync.
- **Cyber Todo & Tier Management**: Consolidated action items (expiring certs, overdue rescores, score drops, pending reviews) with threaded cases and vendor risk-tier assignment with justification and audit trail.

## [2.4.0] - 2025-09-20

### Added
- **SAML SSO & SCIM 2.0 (initial)**: First Service-Provider SAML implementation and an RFC 7643/7644 `/scim/v2/Users` provisioning endpoint with an admin configuration panel and IdP integration guides for Entra ID, Okta, Ping, and Auth0.

## [2.3.1] - 2025-08-16

### Added
- **CVE Waivers**: Mass and inline CVE waive/unwaive with wildcard prefix expansion, scoring integration (waived CVEs excluded from Shodan scoring), and a default rolling 5-year CVE window to reduce banner-based false positives.

## [2.3.0] - 2025-07-19

### Added
- **GRC & TPRM Platform Foundation**: Vendor onboarding, assessment templates and questionnaires, UpGuard/Shodan security ratings (SRS), FAIR-based risk analysis, role-based access control (ACL groups), and the core admin configuration suite.
