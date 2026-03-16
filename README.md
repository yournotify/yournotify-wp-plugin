# Yournotify WordPress Plugin

Official WordPress plugin for Yournotify.

Current capabilities:
- subscribe contacts to Yournotify lists
- send email campaigns through the current `campaigns/email` API
- send SMS campaigns through the current `campaigns/sms` API
- use bearer API-key auth against `api.yournotify.com`
- WooCommerce, automation, drip, and contact form integrations via the current API surface

## Structure

- `yournotify/trunk` contains the current plugin source
- `yournotify/tags` contains historical packaged releases

## Notes

This repo has been normalized to use the current Yournotify API instead of deprecated `/send-email` and `/send-sms` endpoints.
