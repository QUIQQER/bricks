# Google Maps – configuration and cookie consent

Use the **Simple Google Maps** brick to show a location alongside text such as opening hours
or directions. You can require a click on each visit, remember a visitor's consent through
`quiqqer/gdpr`, or embed the map directly.

## Set up the map

1. Create or open a **Simple Google Maps** brick in the target project and language.
   Open **Management & settings**.
2. Enter a place name in **Google Place** and use **Street**, **ZIP code** and **City** to
   identify the location. For example, enter *Brandenburg Gate*, *Pariser Platz*, *10117*
   and *Berlin*.
3. Start with **Zoom** set to `15`. Increase it for a closer view or decrease it to show
   more of the surrounding area.
4. Choose a **Template**. The default puts the content above the map. The two side-by-side
   layouts put the map on the left or right. Add any directions in **Content**.
5. Enter a Google Maps Embed API key in **API Key**. The browser receives this key in the
   embed URL. Restrict it to your websites and the Maps Embed API using
   [Google's setup guide](https://developers.google.com/maps/documentation/embed/get-api-key).
6. Choose when the map should load, save the brick and assign it to the desired page area.

## Choose when the map loads

**Disable auto loading** controls whether the brick checks for consent. When you clear this
checkbox, the editor hides **Cookie entry** and keeps any saved selection for later use.

| Disable auto loading | Cookie entry | What visitors see |
| --- | --- | --- |
| Off | Any | The page embeds the map without asking. |
| On | No entry | **Enable Google Maps** loads this map for the current page view. |
| On | Required (`essential`) | The map loads immediately without asking. |
| On | Preferences | **Allow preferences and load map** unless consent is already valid. |
| On | Statistics | **Allow statistics and load map** unless consent is already valid. |
| On | Marketing | **Allow marketing and load map** unless consent is already valid. |
| On | Entry deleted or unavailable | **Enable Google Maps** loads this map for the current page view. |

With valid consent, the map loads automatically on return visits in the same browser.
Visitors can grant consent through the cookie banner or the map button. **Consent applies
to the entire category.** For example, allowing Preferences on one map also activates other
maps on the page linked to Preferences. Maps linked to Marketing still require Marketing consent.

## Link a cookie entry

Installing Bricks creates no Google Maps entry in the cookie table. To remember consent,
use a version of `quiqqer/gdpr` that includes `CookieSelect`, enable the project's cookie
banner and make sure you have permission to manage cookies (`quiqqer.gdpr.cookies.manage`).

Check **Disable auto loading** and find **Cookie entry**. Choose one of the following options.

- **Use an existing entry.** Select a manual entry for this project and language. Check the
  category and ID if several entries have the same name.
- **Create an entry.** Click **Add**. When the list is empty, the editor offers **Add**
  directly. Review the prefilled name, origin and purpose, enter the **Storage Duration**
  and choose the category agreed with the site owner. The form suggests **Preferences**.
  Confirm the dialog to save the entry in GDPR immediately and select it in the brick.

**Save the brick** to store the link. Closing the brick without saving leaves a newly
created GDPR entry in place.

Use **Edit** to change the selected entry for all bricks that share it. To unlink only this
brick, select **No entry** and save the brick. The entry stays in GDPR.

## Check the result

For a map linked to **Preferences**, open the public page in a fresh private browser window.
Accept only required cookies. You should still see **Allow preferences and load map**.
Click it, check the location, then reopen the page in the same window. The map should load
without another click while the consent remains valid.

## Troubleshooting

- **Cookie entry is hidden.** Check **Disable auto loading** on the brick and review any
  page-specific overrides. A page may inherit the setting from the shared brick.
- **The editor shows a message instead of the selector.** Check the GDPR installation,
  module version, cookie management permission and project banner setting.
- **The map asks on every visit.** Check that the link was saved for the correct project
  and language, the entry still exists and the browser allows site storage. Without a
  compatible GDPR module or an active banner, the protected map requires a click each time.
- **The button still names the old category.** Check the selected entry's ID. With compatible
  versions of `quiqqer/gdpr` and `quiqqer/cache`, changing the entry clears the frontend
  cache. Reload without the browser cache. On older installations, clear the frontend cache.
- **Google displays an error after activation.** Check the API key, the Maps Embed API
  configuration and the allowed website domains.
