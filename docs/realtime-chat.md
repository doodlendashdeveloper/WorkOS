# Real-time chat

Chat updates use Laravel Reverb and Laravel Echo. Message writes and attachments continue through the existing authenticated Laravel endpoints. Reverb broadcasts only change metadata over authorized private conversation channels; clients fetch the current rendered thread and sidebar markup from Laravel.

## Local setup

Add the Reverb values from `.env.example` to the existing `.env` file, then rebuild the Vite assets so the `VITE_REVERB_*` values are included:

```powershell
npm.cmd run build
```

Run the app with `composer run dev`; it starts Laravel, the queue worker, Reverb, and Vite. If you run WAMP/Apache and Vite separately, start Reverb in another terminal:

```powershell
php artisan reverb:start
```

## Deployment

Set unique `REVERB_APP_ID`, `REVERB_APP_KEY`, and `REVERB_APP_SECRET` values per environment. Set `BROADCAST_CONNECTION=reverb`, configure `REVERB_HOST`, `REVERB_PORT`, and `REVERB_SCHEME`, and set `REVERB_ALLOWED_ORIGINS` to the exact hostnames serving WorkOS. Build Vite assets with the matching `VITE_REVERB_*` values and run `php artisan reverb:start` under the deployment process manager behind the site's secure WebSocket proxy.

The private `conversation.{id}` channel authorizer checks current conversation membership before allowing a browser to subscribe.
