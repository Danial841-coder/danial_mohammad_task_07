# GitHub submission workflow (four staged pushes)

The assignment requires a hosted repository URL and a visible staged commit history. Do not upload the whole project in one commit. This repository is prepared with four logical commits. Push them to the empty GitHub repository one at a time so the history is visible in four stages.

## Before the first push

1. Create an empty GitHub repository using the exact naming convention given by the instructor.
2. Do not initialize it with a README, license, or `.gitignore` (the local project already contains them).
3. In the project terminal, connect the remote:

```bash
git remote add origin YOUR_REPOSITORY_URL
git branch -M main
git log --oneline --reverse
```

## Four staged pushes

The archive contains these commits in order:

1. `chore: initialize Laravel 13 REST API project` — framework skeleton, PHP 8.3/Laravel 13 dependency constraints, API bootstrap and configuration.
2. `feat: add clinic entities migrations and seed data` — clinic schema, Eloquent models, relationships and demo data.
3. `feat: implement JWT authentication and dynamic RBAC` — JWT login/register/logout, roles, permissions and protected role-management routes.
4. `feat: implement appointment workflows and API documentation` — schedules, availability, transactional booking, cancellation, check-in/no-show, medical-record policies, Postman collection and documentation.

Push one commit at a time. Replace each placeholder with the matching hash shown by `git log --oneline --reverse`:

```bash
git push -u origin FIRST_COMMIT_HASH:main
git push origin SECOND_COMMIT_HASH:main
git push origin THIRD_COMMIT_HASH:main
git push origin FOURTH_COMMIT_HASH:main
```

Wait for each push to finish successfully before running the next command. The last push moves `main` to the final working version. Submit the repository URL, not this ZIP file.

## Repository hygiene

- Never commit `.env`, `vendor/`, generated secrets, or local database files.
- Keep `.env.example`, source code, migrations, seeders, tests, documentation and the Postman collection.
- Before each push, inspect `git status` and `git log --oneline`.
