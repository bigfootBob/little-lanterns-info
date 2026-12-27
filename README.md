# Little Lanterns website

The site at https://littlelanterns.info: information, contact forms, and a read-only view of a family's logs from
the Little Lanterns app.

## Stack

- React 19, React Router and Recharts, built with Vite
- Firebase: Google sign-in and Firestore, the same project as the app
- PHP for the contact, waitlist and newsletter forms (`public/*.php`), which send email
- Apache on shared hosting, set up by `public/.htaccess`

**The database rules are not in this repo.** They live in the app's repo, `little-lanterns`, and are only deployed
from there. Deploying other rules from here would break the app.

## Work on it

Needs a current LTS version of Node.js.

    npm ci
    cp .env.example .env    # then fill it in; never commit it
    npm run dev
    npm run lint

The PHP forms don't run under `npm run dev`.

## Put it on the server

1. Build it. Without `.env`, the build finishes but sign-in won't work.

       npm ci && npm run build

2. Upload everything **inside** `dist/` to the site's folder with SFTP. Include the hidden file `.htaccess`: turn on
   "show hidden files" in your SFTP program.
3. Delete old files from `assets/` on the server that aren't in `dist/assets/`.
4. Check the live site:
   - Refresh https://littlelanterns.info/about: the page stays
   - https://littlelanterns.info/assets/ doesn't list files
   - http://littlelanterns.info goes to https
   - Google sign-in works, and each form's email arrives

Google sign-in only works from addresses listed in Firebase console > Authentication > Settings > Authorized domains.
Both `littlelanterns.info` and `www.littlelanterns.info` need to be there.
