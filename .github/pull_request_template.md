## What changed
<!-- A short list of what this PR adds or fixes. -->

-

## How to test
<!-- Commands and steps a reviewer can follow. -->

```
php artisan migrate:fresh --seed
php artisan serve
```

## Screenshots
<!-- Required if the PR changes a page. Drag images here. -->

## Checklist
- [ ] The app runs and `php artisan migrate:fresh --seed` works
- [ ] `php artisan test` passes
- [ ] No `.env`, passwords, `vendor/`, `node_modules/` or uploaded files committed
- [ ] User input is validated on the server
- [ ] Output is escaped with `{{ }}` (no `{!! !!}` on user data)
- [ ] Forms have `@csrf`
- [ ] Closes #<!-- issue number -->
