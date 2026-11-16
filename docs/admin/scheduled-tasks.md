# Scheduled tasks

Some work runs by itself: publishing scheduled stories and releasing embargoes, rebuilding sitemaps, sending newsletters, cleaning up old data. Modules add their tasks as they arrive; Phase 0 ships the run-history cleanup. **Settings → Scheduled tasks** lists every one of these tasks, with when it runs next and how its last run went.

## The server line it depends on

Scheduled tasks need one line in the crontab of the user the site runs as:

```cron
* * * * * cd /path/to/newsforge && php artisan schedule:run >> /dev/null 2>&1
```

If the scheduler hasn't run in the last five minutes, the dashboard and the Scheduled tasks page say so, and show the line with the site's path.

## What you can change

For each task Newsforge ships with, you can:

- **change its schedule** with the five cron fields (minute, hour, day, month, weekday). The page describes the schedule in words, for example *Daily at 05:20*, and lists the next five runs;
- **pick another time zone** (the newsroom's time, Europe/Bucharest, is the default);
- **switch it off**;
- **run it now**, whether or not it is switched on;
- **go back to the default schedule**.

Each task keeps a **history** of its runs for 30 days, and at least its last 20 runs whatever their age: when it started, how long it took, whether it succeeded, and what it printed. Passwords, tokens and keys are removed from the stored output.

A task that hasn't started 15 minutes after it was due is marked **Late**. A time before the site was installed doesn't count, so a new install starts with no late tasks.

## Pausing everything

*Pause all tasks* stops every scheduled task from starting, for example during an incident or a large import. Tasks can still be run by hand. *Resume tasks* switches them back on.

## Your own tasks

*Add a task* runs one of the **allowed** Artisan commands at a time you choose: the commands Newsforge's own tasks use, and a few safe maintenance commands (such as `auth:clear-resets` or `model:prune`). Any other command is refused, and commands may contain only letters, digits and `: _ - = . , / @ \`, so nothing can reach the server's shell. The server owner can allow more commands in `config/newsforge.php` (`scheduler.allowed_commands`). Adding or changing a task asks for your password again.

System (shell) commands are off unless the server owner sets `SCHEDULER_ALLOW_SHELL=true` in the site's `.env`.

## Daylight saving time

Schedules follow the clock on the wall. When the clocks go back in October, a task set for 03:30 runs once, not twice. When they go forward in March and 03:30 never happens, it runs at the first minute after the change.
