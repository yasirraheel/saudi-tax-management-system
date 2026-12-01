package com.shahabtech.mizan.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Typography
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.sp

/** Read the active palette anywhere: `MizanTheme.colors.green` etc. */
val LocalMizanPalette = staticCompositionLocalOf { LightPalette }

object MizanTheme {
    val colors: MizanPalette
        @Composable get() = LocalMizanPalette.current
}

/**
 * App theme. [dark] follows the user's choice (system / light / dark).
 * [overrides] are the user's runtime brand tweaks from Appearance settings:
 * a map of slot name to a color. They are applied on top of the base palette
 * so one change recolors the entire app at once, which is the whole point of
 * keeping every color in [MizanPalette].
 */
@Composable
fun MizanAppTheme(
    dark: Boolean = isSystemInDarkTheme(),
    overrides: Map<String, Color> = emptyMap(),
    content: @Composable () -> Unit
) {
    var palette = if (dark) DarkPalette else LightPalette
    if (overrides.isNotEmpty()) {
        palette = palette.copy(
            green = overrides["green"] ?: palette.green,
            gold = overrides["gold"] ?: palette.gold,
            blue = overrides["blue"] ?: palette.blue,
            magenta = overrides["magenta"] ?: palette.magenta,
            lime = overrides["lime"] ?: palette.lime
        )
    }
    val scheme = if (dark) {
        darkColorScheme(
            primary = palette.blue, onPrimary = palette.onPrimary,
            secondary = palette.green, onSecondary = palette.onPrimary,
            tertiary = palette.gold, error = palette.magenta,
            background = palette.background, onBackground = palette.ink,
            surface = palette.surface, onSurface = palette.ink,
            surfaceVariant = palette.surfaceAlt, onSurfaceVariant = palette.inkSoft,
            outline = palette.border
        )
    } else {
        lightColorScheme(
            primary = palette.blue, onPrimary = palette.onPrimary,
            secondary = palette.green, onSecondary = palette.onPrimary,
            tertiary = palette.gold, error = palette.magenta,
            background = palette.background, onBackground = palette.ink,
            surface = palette.surface, onSurface = palette.ink,
            surfaceVariant = palette.surfaceAlt, onSurfaceVariant = palette.inkSoft,
            outline = palette.border
        )
    }
    // Tahoma-like body and Trebuchet-like headings, matching the web app:
    // Android has no Tahoma, so the platform sans is used with the same
    // weight/size relationships as the web theme.
    val type = Typography(
        headlineSmall = TextStyle(fontFamily = FontFamily.SansSerif, fontWeight = FontWeight.Bold, fontSize = 22.sp),
        titleLarge = TextStyle(fontFamily = FontFamily.SansSerif, fontWeight = FontWeight.Bold, fontSize = 19.sp),
        titleMedium = TextStyle(fontFamily = FontFamily.SansSerif, fontWeight = FontWeight.SemiBold, fontSize = 16.sp),
        bodyLarge = TextStyle(fontFamily = FontFamily.Default, fontSize = 15.sp),
        bodyMedium = TextStyle(fontFamily = FontFamily.Default, fontSize = 13.5.sp),
        labelLarge = TextStyle(fontFamily = FontFamily.Default, fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
    )
    CompositionLocalProvider(LocalMizanPalette provides palette) {
        MaterialTheme(colorScheme = scheme, typography = type, content = content)
    }
}
