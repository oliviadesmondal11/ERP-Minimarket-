# RantauMart ERP — Supabase edition

This package stores shared ERP data in Supabase Postgres. The bundled SQLite files are used only as the initial fixture and owner reset baseline. The app connects through `DATABASE_URL`, disables prepared statements for Supabase's shared transaction pooler, and requires SSL.

## 1. Create the Supabase database

1. Create a Supabase project and save its database password privately.
2. In the Supabase project, click **Connect**.
3. Select **Transaction pooler** and copy its connection URI. This is the recommended connection mode for Vercel serverless functions.
4. Replace the password placeholder in the URI with the database password. URL-encode reserved characters in the password. Never commit this URI to GitHub.

## 2. Add Supabase to Vercel

1. Open the ERP project in Vercel, then go to **Settings → Environment Variables**.
2. Edit the existing `DATABASE_URL` value that points to Neon, or remove that value and add a new variable named `DATABASE_URL`.
3. Paste the Supabase **Transaction pooler** URI as its value and select **Production**.
4. Save the variable. If the Neon integration is still linked and manages the same variable, disconnect that integration from the Vercel project so it cannot restore the old Neon URL. This does not require deleting your Neon database.

## 3. Replace the GitHub application files

Copy the contents of this package into the repository directory used by Vercel, currently `ERP-Minimarket/app`. Include `app.py`, `postgres_store.py`, `api/`, `database/`, `requirements.txt`, `.python-version`, and `vercel.json`.

Commit the changes to `main`. Confirm Vercel **Root Directory** remains `ERP-Minimarket/app`, then deploy. Vercel must build again after changing `DATABASE_URL` because environment changes apply to new deployments.

## First use and reset

On its first database request, the application creates the ERP tables in Supabase and imports `database/rantaumart.db`. Do not create or populate those ERP tables manually. Later transactions are written to Supabase and shared across visitors. The owner **Reset data** action restores the initial fixture for everyone.

## Security note

The seeded quick-login behavior is retained for the group demo. Anyone who can reach the public site can sign in as a seeded role. Use only fictional/demo data, never real customer, employee, or financial records.
