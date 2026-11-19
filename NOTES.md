# myadminextra — ops notes

## Admin controllers need a `ps_tab` row (2026-11-19)

**Symptom:** on gellifique.eu, *Orders → bulk "Print slips"* opened
`index.php?controller=AdminPrintDeliverySlips?ids=…` and showed
"The controller AdminPrintDeliverySlips?ids=… is missing or invalid",
while the identical URL worked on gellifique.co.uk.

**Cause:** PrestaShop 1.7 only dispatches an admin URL to a module's
`ModuleAdminController` if `ps_tab` has a row with
`class_name = 'AdminPrintDeliverySlips'` and `module = 'myadminextra'`.
Module files were identical on both shops; the difference was the DB:

- co.uk: row present (id_tab 286, hidden `active=0`), created when the module
  was installed/reset after the controller existed (PS auto-registers
  undeclared module admin controllers on install).
- eu: no row — the module was installed there (DB version 0.1.0) before the
  controller was added and never reset since.

(The odd `controller=X?ids=…` form is fine — PS's Dispatcher splits the
`?ids=` part out itself.)

**Fix:**
1. Added the missing tab on gellifique.eu via PS's own `Tab` class
   (`new Tab()`, `class_name=AdminPrintDeliverySlips`, `module=myadminextra`,
   `id_parent=0`, `active=0`, name in all languages) → id_tab 261.
2. Declared the tab in `Myadminextra::$tabs` so any future install/reset
   creates it explicitly. This code change is **in the repo only — not yet
   deployed** to either shop (deploying it is harmless; it does nothing on
   existing installs unless the module is reset/reinstalled).

**If you add another admin controller:** either reset the module on each shop
or add the `ps_tab` row by hand (as above) on each shop — otherwise you get the
same "missing or invalid" error.
