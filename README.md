# Badge Celebration

**Moodle local plugin** · local_badgecelebration · 0.1.1 (Beta)

Celebrate newly issued Moodle badges in an accessible dialog.

The plugin checks for new awards, displays them one at a time and records acknowledgement. It uses existing Moodle badges and does not award points or change badge criteria.

## Install in a test environment

Use a clean, isolated Moodle instance. Minimum Moodle build from version.php is 2024100700. Copy the repository contents into local/badgecelebration/ so version.php sits directly inside that directory. Open Site administration → Notifications and finish setup. Use synthetic data only.

## Smoke test

Enable badges on a test site, then issue a new badge after installation. Check the dialog with a learner account. Try the reminder, revisit the page and acknowledge the award. Confirm it stays dismissed after reload. Run the included tests in a configured Moodle PHPUnit environment.

## Scope and limitations

Previously issued awards are excluded at installation. The interface checks periodically rather than using real-time push.

## Project

Developed by Anna Pereverzeva. English and Russian language packs are included. This is a sanitised source snapshot, not an official Moodle distribution.
