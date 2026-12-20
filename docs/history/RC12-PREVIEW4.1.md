# RC12 Preview 4.1

Align world boss library action controls by removing inherited submit-button margin when the confirmation checkbox is hidden and using common control dimensions. Retain all publishing handlers and confirmation requirements. Update sidebar, browser title, stylesheet cache key and installer version; retain Preview 4 identity and publishing grant compatibility.

For an existing registered Preview 4 installation run `python3 apply-patch.py` as root, or use `./install.sh` and Upgrade. The patch uses the normal protected maintenance engine and requires online realm discovery. No world content or schema changes are introduced by this release. Fresh installations use the full installer.

49 existing automated tests passed. Live server/browser verification remains required.
