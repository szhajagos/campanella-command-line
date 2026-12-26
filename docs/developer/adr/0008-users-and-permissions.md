# ADR 0008: Users, permissions and the web console

- Status: accepted
- Date: 2026-12-26

## Context

People other than the owner of the server, and later the AI user, need accounts with limited rights. The web console brings the whole command language to a page that anyone on the internet can reach.

## Decision

**Permissions belong to commands, roles collect them.** Every command names one permission. A role is a set of them, a user has any number of roles, and there are no exceptions for single users. `all` stands for every permission, including those of later versions.

**User 1 may do everything, whatever its roles are.** It cannot be blocked or removed by anyone, not even on the command line, and only user 1 and the command line can change it.

**Nobody can give more than they have.** A user can only give or take permissions that they have, and only manage users who may do no more than they. Without this rule, `user.manage` alone would be as good as `all`.

**These rules look at changes, not at commands.** `AccessGuard` checks the recorded changes of every command before they take effect. Undo, redo and scripts produce the same kind of changes, so they cannot get around the rules.

**Passwords and sessions are not commands.** The command log keeps the arguments and the changed rows of every command, and a password must not get there, not even as a hash. They have tables of their own. `bin/campanella user:password` sets a password, and signed-in users can change their own at `/admin/password`.

**Sessions are our own small table** instead of the session files of PHP, which hosting providers may share or delete. The database knows only the hash of a token. The user is read again at every request, so blocking someone or changing their roles has an effect at once.

## Protection of the sign-in

- HTTPS only, except in the development environment.
- Bcrypt; passwords have at least 12 characters.
- At most 10 failed attempts in 15 minutes from one network, and 100 for one name. The answer does not tell whether the name exists.
- Cookies are `HttpOnly`, `SameSite=Lax` and bound to the host. `Lax` rather than `Strict`, because the OAuth sign-in of 0.4 starts from another site.
- Forms carry a token, and requests that a browser marks as coming from another site are refused.
- The admin area allows scripts from the site itself only; public pages still allow none.
- A session ends after 12 hours without use, and after 7 days in any case.

## Consequences

- `user create` for the first user cannot be undone. If it is part of a script, neither can the script.
- A new user can only sign in after somebody with shell access has set a password. Invitation links could change that later.
- After `user remove` and an undo the user has no password any more.
- The rights of the last administrator besides user 1 can be removed; user 1 can always give them back.
- There is no second factor yet.
