# Google Maps – configuration and cookie consent

Use the **Simple Google Maps** brick to show a location alongside text such as opening hours
or directions. You can require a click on each visit, remember a visitor's consent through
`quiqqer/gdpr`, or embed the map directly.

## What the brick can do

- **Arrange map and text.** Content above the map, or a map on the left or right with a content
  column next to it.
- **Reuse the address.** The address fields locate the map and can also appear in the content
  column and on the placeholder.
- **Wait for consent.** Load the map immediately, after a click, or after consent to a cookie
  category.
- **Show a designed placeholder.** Four views on a drawn map preview replace the map until it loads.

Colours, corner radii, shadows and spacing come from the active template, including dark mode.
Bricks saved before these design settings existed use the defaults.

## Set up the map

1. Create or open a **Simple Google Maps** brick in the target project and language.
   Open **Management & settings**.
2. Enter a place name in **Google Place** and use **Street**, **ZIP code** and **City** to
   identify the location. For example, enter *Brandenburg Gate*, *Pariser Platz*, *10117*
   and *Berlin*.
3. Start with **Zoom** set to `15`. Increase it for a closer view or decrease it to show
   more of the surrounding area.
4. Choose a **Template** and add opening hours or directions in **Content**. See
   [Arrange map and content](#arrange-map-and-content).
5. Enter a Google Maps Embed API key in **API Key**. The browser receives this key in the
   embed URL. Restrict it to your websites and the Maps Embed API using
   [Google's setup guide](https://developers.google.com/maps/documentation/embed/get-api-key).
6. Choose when the map should load, save the brick and assign it to the desired page area.

## Arrange map and content

The default **Template** puts the content above the map. The two side-by-side templates put the
map on the left or right and the content in a column with a subtle background. Both columns have
the same height and wrap below each other when space gets narrow, with the map first. Without
content or address, the map uses the full width.

Three settings apply only to the side-by-side templates:

- **Address in the content** shows the address with a pin above or below the content, so editors
  do not have to enter it twice. It is off by default.
- **Content position** aligns the column vertically: top, centre (default) or bottom.
- **Content alignment** aligns the column horizontally: left (default), centred or right. The
  automatic address moves as one block and its lines stay left-aligned. An alignment set in the
  editor takes precedence for that text.

**Minimum map height** works with every template. Enter a CSS value such as `300px`, `25rem` or
`40vh`; a number without a unit counts as pixels, and an empty field means `300px`. The map grows
when the placeholder or the content column needs more space. Themes can override the value with
`--quiqqer-bricks-controls-simpleGoogleMaps-minHeight`.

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

## Choose the placeholder design

With **Disable auto loading** checked, visitors see a placeholder until the map loads.
**Placeholder view** sets its layout:

| View | What visitors see | Suits |
| --- | --- | --- |
| Glass card (default) | Notice and button on a floating card | Most pages |
| Address on the preview | Pin with the address, button in a bar at the bottom | Contact pages |
| Switch in a header bar | Header with a switch that disappears once the map loads | Wide maps |
| Corner chip | Small button at the bottom right, preview almost free | Narrow columns |

**Map preview** shows the background **Blurred** (default) or **Gray**. It is a drawn map without
labels that ships with the package. It does not show the real location and loads nothing from Google.

The editor shows a live preview below **Placeholder view**.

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

## Setting names

Use these names when you set the brick through an API or MCP tools. `bricks.xml` is the
authoritative list.

| Setting | Name | Values |
| --- | --- | --- |
| Template | `template` | `standard`, `nextToEachOther` (map left), `nextToEachOther.right` (map right) |
| Address in the content | `addressPosition` | empty (off), `above`, `below` |
| Content position | `contentPosition` | `top`, `center`, `bottom` |
| Content alignment | `contentAlignment` | `left`, `center`, `right` |
| Minimum map height | `mapMinHeight` | CSS length, empty for `300px` |
| Disable auto loading | `preventLoadMap` | `true`, `false` |
| Cookie entry | `cookieRef` | `<project>/<language>/<id>`, empty for click-to-load |
| Placeholder view | `consentLayout` | `glass`, `address`, `switch`, `chip` |
| Map preview | `consentPreview` | `blur`, `gray` |
| Address | `place`, `street`, `zip`, `city` | Text |
