# PayUp Links: Run Uploaded Project As-Is

## Platform
Web app

## What it is
The uploaded project (payup-links-project-20261206-104639.zip) is unzipped and run exactly as it is, with no changes.
The user gets a live preview link so they can see how the project currently looks and works.

## Who it's for
The project owner, who wants to see the current state of their existing project.

## Core features and experience
- The zip is extracted and the project is started in its original form.
- No code, design, text, settings or features are changed, added or removed.
- A preview URL is shared once the project is running.
- If the project cannot start without changes (for example, missing settings or app keys), nothing is fixed. The user gets a plain report of what is missing and why it won't start, and no preview is shared.

## Phase 1
- Extract the uploaded zip
- Start the project exactly as uploaded
- Share the preview URL, or a report of what stops it from starting
- Later phase: any fixes, changes or new features, only if the user asks for them

## Assumptions
- The project is treated as a web app; if the zip shows otherwise, it is still run in whatever form it was built, with no changes.
- Installing the project's own listed dependencies and starting its existing services counts as running it, not as changing it.
- Any app keys or settings the project needs are not added or invented; missing ones go into the report.