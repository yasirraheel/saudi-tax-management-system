# Mizan Color Palette: STRICT RULE FOR EVERY FUTURE CHANGE

**Read this before touching any CSS, view, email, PDF or graphic in this
project. This palette is locked by the product owner. It is not a
suggestion and it is not open to reinterpretation.**

Any AI agent, developer or designer who works on this project in the
future MUST follow this file exactly. If a change seems to need a color
that is not listed here, stop and use the closest listed color instead.
Never invent a new hue. Never substitute a "similar" color from a
framework default (no Tailwind blue, no Bootstrap colors, no random
hex values).

## The five brand colors (the whole palette)

| Role | Hex | Where it is used |
| --- | --- | --- |
| Green (primary) | `#04E762` | Confirm and positive actions, success states, active accents |
| Blue | `#00A1E4` | Primary buttons, links, Edit/View actions, info accents |
| Magenta | `#DC0073` | Delete and danger actions, destructive confirmations |
| Gold | `#F5B700` | Highlights, card top borders, premium accents |
| Lime | `#89FC00` | Chart fills and soft highlight accents |

## Supporting shades already in the design (allowed, do not add more)

These are shades or tints of the five hues above. They already exist in
`public/css/app.css` and may be reused. No other shade may be added
without the owner's approval.

| Hex | Relationship | Use |
| --- | --- | --- |
| `#007BB0` | darker blue | Blue text on light backgrounds (`--orange-d`) |
| `#33B5EC` | lighter blue | Blue text and borders in dark theme |
| `#038C3F` | darker green | Green text on light backgrounds (`--cyan-d`) |
| `#F06BA8` | lighter magenta | Magenta text and borders in dark theme |
| `#B4005F` | darker magenta | Danger button hover |
| `#F7D774` | lighter gold | Table and card hairline borders (`--line`) |
| `#053523` | deep green ink | Main text color, dark headings (`--navy`) |
| `#07492E` | deep green | Dark theme surface |
| `#02180E` | deepest green | Dark theme background |
| `#F2FDF4` | palest green tint | Light theme background (`--cream`) |
| `#FDFFFD` | near white | Light theme surface (`--paper`) |

## CSS variable warning

The variable names in `public/css/app.css` are historical and
**misleading on purpose of history, not of meaning**:

- `--orange` is the BLUE `#00A1E4`
- `--cyan` is the GREEN `#04E762`
- `--navy` is the deep green ink `#053523`

Do NOT rename the variables and do NOT "correct" their values. Read the
hex, never the name.

## Rules that must hold in every change

1. Only the colors in this file may appear in the UI, PDFs and emails.
2. Every interactive element (buttons, table action buttons, dialogs,
   chips, form controls) must be clearly visible in BOTH the light
   theme and the dark theme. In the dark theme, use the lighter tints
   listed above (`#33B5EC`, `#F06BA8`, `#04E762`); never leave a dark
   shade sitting on a dark surface.
3. Action meanings keep their colors everywhere: blue for edit, view
   and primary actions; green for confirm, save and positive actions;
   magenta for delete and danger. Do not recolor an action.
4. Native browser dialogs (alert/confirm) are forbidden. Confirmations
   use the app's own themed dialog (`partials/confirm-dialog`), which
   follows this palette.
5. Before delivering any UI change, test it in a real browser in the
   light theme AND the dark theme, on desktop and mobile widths, with
   no horizontal scrolling.
6. Typography is part of the lock: body text is Tahoma, headings are
   Trebuchet MS. Do not change the fonts.

## Origin

This palette comes from the approved v9 design template
(`workspace/saudi-tax-saas/ui-mockup-v9-clean/template.html` in the
owner's workspace) and was locked on 2026-12-01. The owner restated the
rule on 2026-12-01: the palette stays exactly this, in every case, and
every control must stay visible in both themes.
