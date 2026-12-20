# RC12 Preview 6.9.1 — System Check table alignment

- System Check now reserves a 182px Status column, with the header and every status kept on one line.
- The Dependency column uses a consistent width, the Detected column wraps lengthy versions and paths, and status cells align vertically to multi-line rows.
- On narrow windows the table scrolls within its own keyboard-focusable region rather than pushing the wizard layout or breaking status text.
- This is a presentation-only correction. The Preview 6.9 dependency workflow, private Node.js runtime, data checks, job handling, and publishing grants are unchanged. Registered 6.9 installations remain eligible for the normal journaled upgrade.

No dependency removal, fresh asset extraction, or Studio database reset is necessary solely to use this revised installer wizard.
