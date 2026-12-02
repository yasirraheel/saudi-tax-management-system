package com.shahabtech.mizan.ui.components

import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.slideInVertically
import androidx.compose.animation.slideOutVertically
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.DateRange
import androidx.compose.material.icons.filled.Check
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Error
import androidx.compose.material.icons.filled.KeyboardArrowDown
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.DatePicker
import androidx.compose.material3.DatePickerDefaults
import androidx.compose.material3.DatePickerDialog
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.TextButton
import androidx.compose.material3.rememberDatePickerState
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.Icon
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Text
import androidx.compose.material3.ripple
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.window.Dialog
import com.shahabtech.mizan.theme.MizanTheme
import kotlinx.coroutines.delay

/** Button kinds follow the locked action colors: blue primary, green confirm, magenta danger. */
enum class BtnKind { Primary, Confirm, Danger, Ghost }

@Composable
fun MizanButton(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    kind: BtnKind = BtnKind.Primary,
    enabled: Boolean = true,
    loading: Boolean = false
) {
    val c = MizanTheme.colors
    val bg = when (kind) {
        BtnKind.Primary -> c.blue
        BtnKind.Confirm -> c.green
        BtnKind.Danger -> c.magenta
        BtnKind.Ghost -> c.surface
    }
    val fg = if (kind == BtnKind.Ghost) c.blueDark else c.onPrimary
    Button(
        onClick = onClick,
        enabled = enabled && !loading,
        modifier = modifier.height(48.dp),
        shape = RoundedCornerShape(12.dp),
        colors = ButtonDefaults.buttonColors(containerColor = bg, contentColor = fg),
        // Ghost sits on the surface color, so without a border it vanishes inside cards.
        border = if (kind == BtnKind.Ghost) androidx.compose.foundation.BorderStroke(1.dp, c.border) else null,
        elevation = ButtonDefaults.buttonElevation(defaultElevation = 2.dp, pressedElevation = 0.dp),
        contentPadding = PaddingValues(horizontal = 14.dp)
    ) {
        if (loading) {
            CircularProgressIndicator(color = fg, modifier = Modifier.size(18.dp), strokeWidth = 2.dp)
            Spacer(Modifier.width(8.dp))
        }
        // Button labels never wrap to a second line, anywhere in the app.
        Text(text, fontWeight = FontWeight.SemiBold, fontSize = 14.5.sp, maxLines = 1, softWrap = false, overflow = TextOverflow.Ellipsis)
    }
}

@Composable
fun MizanTextField(
    value: String,
    onChange: (String) -> Unit,
    label: String,
    modifier: Modifier = Modifier,
    numeric: Boolean = false,
    multiline: Boolean = false,
    enabled: Boolean = true
) {
    val c = MizanTheme.colors
    OutlinedTextField(
        value = value,
        onValueChange = onChange,
        label = { Text(label) },
        modifier = modifier.fillMaxWidth(),
        enabled = enabled,
        singleLine = !multiline,
        minLines = if (multiline) 3 else 1,
        shape = RoundedCornerShape(12.dp),
        keyboardOptions = KeyboardOptions(keyboardType = if (numeric) KeyboardType.Decimal else KeyboardType.Text),
        colors = OutlinedTextFieldDefaults.colors(
            focusedBorderColor = c.blue, unfocusedBorderColor = c.border,
            focusedLabelColor = c.blueDark, unfocusedLabelColor = c.inkSoft,
            focusedContainerColor = c.surface, unfocusedContainerColor = c.surface,
            cursorColor = c.blue
        )
    )
}

/** Date field: tap to pick from a calendar, never typed by hand. The value stays ISO yyyy-MM-dd. */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MizanDateField(
    value: String,
    onChange: (String) -> Unit,
    label: String,
    modifier: Modifier = Modifier
) {
    val c = MizanTheme.colors
    var open by remember { mutableStateOf(false) }
    val pickerState = rememberDatePickerState()
    LaunchedEffect(open) {
        if (open) pickerState.selectedDateMillis = runCatching {
            java.time.LocalDate.parse(value).atStartOfDay(java.time.ZoneOffset.UTC).toInstant().toEpochMilli()
        }.getOrNull()
    }
    Column(modifier = modifier.fillMaxWidth()) {
        Text(label, fontSize = 11.5.sp, color = c.inkSoft, modifier = Modifier.padding(start = 4.dp, bottom = 3.dp))
        Box(
            modifier = Modifier.fillMaxWidth().height(52.dp)
                .clip(RoundedCornerShape(12.dp))
                .background(c.surface)
                .border(1.dp, if (open) c.blue else c.border, RoundedCornerShape(12.dp))
                .clickable(
                    interactionSource = remember { MutableInteractionSource() },
                    indication = ripple(color = c.blueSoft)
                ) { open = true }
                .padding(horizontal = 14.dp),
            contentAlignment = Alignment.CenterStart
        ) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Text(value.ifBlank { "Select date" }, fontSize = 14.5.sp, color = if (value.isBlank()) c.inkSoft else c.ink, maxLines = 1, softWrap = false)
                Icon(Icons.Filled.DateRange, contentDescription = null, tint = c.blueDark)
            }
        }
    }
    if (open) {
        DatePickerDialog(
            onDismissRequest = { open = false },
            colors = DatePickerDefaults.colors(containerColor = c.surface),
            confirmButton = {
                Row {
                    if (value.isNotBlank()) TextButton(onClick = { onChange(""); open = false }) { Text("Clear", color = c.magentaDark) }
                    TextButton(onClick = {
                        val millis = pickerState.selectedDateMillis
                        if (millis != null) onChange(java.time.Instant.ofEpochMilli(millis).atZone(java.time.ZoneOffset.UTC).toLocalDate().toString())
                        open = false
                    }) { Text("OK", color = c.blueDark) }
                }
            },
            dismissButton = { TextButton(onClick = { open = false }) { Text("Cancel", color = c.inkSoft) } }
        ) {
            DatePicker(state = pickerState, showModeToggle = false)
        }
    }
}

/** Custom dropdown (spinner): palette styled, never the plain native look. */
@Composable
fun MizanDropdown(
    label: String,
    value: String,
    options: List<String>,
    onSelect: (Int) -> Unit,
    modifier: Modifier = Modifier
) {
    val c = MizanTheme.colors
    var open by remember { mutableStateOf(false) }
    Column(modifier = modifier.fillMaxWidth()) {
        Text(label, fontSize = 11.5.sp, color = c.inkSoft, modifier = Modifier.padding(start = 4.dp, bottom = 3.dp))
        Box(
            modifier = Modifier.fillMaxWidth().height(52.dp)
                .clip(RoundedCornerShape(12.dp))
                .background(c.surface)
                .border(1.dp, if (open) c.blue else c.border, RoundedCornerShape(12.dp))
                .clickable(
                    interactionSource = remember { MutableInteractionSource() },
                    indication = ripple(color = c.blueSoft)
                ) { open = true }
                .padding(horizontal = 14.dp),
            contentAlignment = Alignment.CenterStart
        ) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Text(value.ifBlank { "Select" }, fontSize = 14.5.sp, color = c.ink)
                Icon(Icons.Filled.KeyboardArrowDown, contentDescription = null, tint = c.blueDark)
            }
            DropdownMenu(expanded = open, onDismissRequest = { open = false }, modifier = Modifier.background(c.surface)) {
                options.forEachIndexed { i, opt ->
                    DropdownMenuItem(
                        text = { Text(opt, color = c.ink) },
                        onClick = { open = false; onSelect(i) }
                    )
                }
            }
        }
    }
}

@Composable
fun MizanCard(modifier: Modifier = Modifier, content: @Composable androidx.compose.foundation.layout.ColumnScope.() -> Unit) {
    val c = MizanTheme.colors
    Card(
        modifier = modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = c.surface),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.5.dp),
        border = androidx.compose.foundation.BorderStroke(1.dp, c.border)
    ) {
        // Children stack vertically in a Column. (A Box here stacked card rows
        // on top of each other, which is what overlapped the list cards.)
        Column(Modifier.padding(14.dp)) { content() }
    }
}

/** Small outlined action button for card rows: clearly a button, never a bare text or a heavy block. */
@Composable
fun MizanOutlineButton(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    kind: BtnKind = BtnKind.Primary,
    enabled: Boolean = true
) {
    val c = MizanTheme.colors
    val (accent, fg) = when (kind) {
        BtnKind.Danger -> c.magenta to c.magentaDark
        BtnKind.Confirm -> c.green to c.greenDark
        else -> c.blue to c.blueDark
    }
    Box(
        modifier.height(40.dp).clip(RoundedCornerShape(10.dp)).background(c.surfaceAlt)
            .border(1.dp, accent, RoundedCornerShape(10.dp))
            .clickable(
                enabled = enabled,
                interactionSource = remember { MutableInteractionSource() },
                indication = ripple(color = c.blueSoft)
            ) { onClick() }
            .padding(horizontal = 14.dp),
        contentAlignment = Alignment.Center
    ) {
        Text(text, fontSize = 13.5.sp, fontWeight = FontWeight.SemiBold, color = fg, maxLines = 1, softWrap = false)
    }
}

@Composable
fun StatusChip(status: String) {
    val c = MizanTheme.colors
    val (bg, fg) = when (status.lowercase()) {
        "paid", "active", "filed", "delivered", "accepted", "cleared", "reported", "signed" -> c.green to c.ink
        "draft", "trial" -> c.goldSoft to c.ink
        "sent", "open", "dispatched", "generated" -> c.blueSoft to c.ink
        "partially paid" -> c.gold to c.ink
        "overdue", "declined", "failed", "suspended", "stopped" -> c.magentaSoft to c.ink
        else -> c.surfaceAlt to c.inkSoft
    }
    Box(
        Modifier.clip(RoundedCornerShape(50)).background(bg).padding(horizontal = 9.dp, vertical = 3.dp)
    ) {
        Text(status, fontSize = 11.sp, fontWeight = FontWeight.SemiBold, color = fg)
    }
}

/** Custom confirm dialog in the app palette, used for every delete and destructive action. */
@Composable
fun MizanConfirmDialog(
    show: Boolean,
    title: String,
    body: String,
    confirmText: String,
    onConfirm: () -> Unit,
    onDismiss: () -> Unit
) {
    if (!show) return
    val c = MizanTheme.colors
    Dialog(onDismissRequest = onDismiss) {
        Card(shape = RoundedCornerShape(20.dp), colors = CardDefaults.cardColors(containerColor = c.surface)) {
            Column(Modifier.padding(20.dp), horizontalAlignment = Alignment.CenterHorizontally) {
                Box(
                    Modifier.size(46.dp).clip(RoundedCornerShape(50)).background(c.magentaSoft),
                    contentAlignment = Alignment.Center
                ) { Text("!", fontSize = 24.sp, fontWeight = FontWeight.Bold, color = c.magentaDark) }
                Spacer(Modifier.height(10.dp))
                Text(title, fontWeight = FontWeight.Bold, fontSize = 17.sp, color = c.ink)
                Spacer(Modifier.height(6.dp))
                Text(body, fontSize = 13.5.sp, color = c.inkSoft)
                Spacer(Modifier.height(16.dp))
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    OutlinedButton(onClick = onDismiss, modifier = Modifier.weight(1f).height(46.dp), shape = RoundedCornerShape(12.dp)) {
                        Text("Cancel", color = c.inkSoft)
                    }
                    MizanButton(confirmText, onConfirm, Modifier.weight(1f), kind = BtnKind.Danger)
                }
            }
        }
    }
}

data class ToastMsg(val text: String, val ok: Boolean, val id: Long = System.nanoTime())

/** Custom toast host: slides up from the bottom, palette colored, auto dismisses. */
@Composable
fun MizanToastHost(toast: ToastMsg?, onDone: () -> Unit) {
    val c = MizanTheme.colors
    var visible by remember(toast) { mutableStateOf(toast != null) }
    LaunchedEffect(toast) {
        if (toast != null) {
            visible = true
            delay(3200)
            visible = false
            delay(250)
            onDone()
        }
    }
    Box(Modifier.fillMaxWidth().padding(16.dp), contentAlignment = Alignment.BottomCenter) {
        AnimatedVisibility(visible && toast != null, enter = slideInVertically { it } + fadeIn(), exit = slideOutVertically { it } + fadeOut()) {
            if (toast != null) {
                Row(
                    Modifier.clip(RoundedCornerShape(14.dp))
                        .background(if (toast.ok) c.greenDark else c.magentaDark)
                        .padding(horizontal = 14.dp, vertical = 11.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Icon(
                        if (toast.ok) Icons.Filled.CheckCircle else Icons.Filled.Error,
                        contentDescription = null, tint = c.onPrimary, modifier = Modifier.size(19.dp)
                    )
                    Spacer(Modifier.width(9.dp))
                    Text(toast.text, color = c.onPrimary, fontSize = 13.5.sp, fontWeight = FontWeight.Medium)
                }
            }
        }
    }
}

@Composable
fun LoadingBox() {
    val c = MizanTheme.colors
    Box(Modifier.fillMaxWidth().padding(40.dp), contentAlignment = Alignment.Center) {
        CircularProgressIndicator(color = c.blue)
    }
}

@Composable
fun EmptyText(text: String) {
    val c = MizanTheme.colors
    Text(text, color = c.inkSoft, fontSize = 13.5.sp, modifier = Modifier.padding(24.dp))
}

/** Proper empty state for list screens: soft icon badge, a title and one short line. */
@Composable
fun MizanEmptyState(icon: ImageVector, title: String, subtitle: String = "", modifier: Modifier = Modifier) {
    val c = MizanTheme.colors
    Column(
        modifier.fillMaxWidth().padding(vertical = 38.dp, horizontal = 24.dp),
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        Box(
            Modifier.clip(CircleShape).background(c.blueSoft).padding(18.dp),
            contentAlignment = Alignment.Center
        ) {
            Icon(icon, contentDescription = null, tint = c.blueDark, modifier = Modifier.height(30.dp))
        }
        Spacer(Modifier.height(14.dp))
        Text(title, fontSize = 15.5.sp, fontWeight = FontWeight.Bold, color = c.ink, textAlign = TextAlign.Center, maxLines = 1)
        if (subtitle.isNotBlank()) {
            Spacer(Modifier.height(5.dp))
            Text(subtitle, fontSize = 12.5.sp, color = c.inkSoft, textAlign = TextAlign.Center, maxLines = 2)
        }
    }
}

@Composable
fun KpiCard(label: String, value: String, modifier: Modifier = Modifier, accent: Color? = null) {
    val c = MizanTheme.colors
    MizanCard(modifier) {
        Column {
            Box(Modifier.fillMaxWidth().height(4.dp).clip(RoundedCornerShape(4.dp)).background(accent ?: c.gold))
            Spacer(Modifier.height(8.dp))
            Text(label.uppercase(), fontSize = 10.5.sp, color = c.inkSoft, fontWeight = FontWeight.SemiBold)
            Text(value, fontSize = 18.sp, fontWeight = FontWeight.Bold, color = c.ink, maxLines = 1, softWrap = false, overflow = TextOverflow.Ellipsis)
        }
    }
}

/** The Zoho style document life cycle: ordered stages for each document kind,
 *  done stages green with a check, the current stage blue, later stages muted.
 *  Off-path endings (Declined, Void) and flags (Overdue, Expired) show as a tag. */
fun lifecycleStages(kind: String): List<String> = when (kind) {
    "invoice" -> listOf("Draft", "Sent", "Partially Paid", "Paid")
    "bill" -> listOf("Draft", "Open", "Partially Paid", "Paid")
    "quote" -> listOf("Draft", "Sent", "Accepted", "Invoiced")
    "challan" -> listOf("Draft", "Dispatched", "Delivered", "Invoiced")
    "credit", "vendorcredit" -> listOf("Open", "Closed")
    else -> emptyList()
}

@Composable
fun LifecycleStepper(kind: String, status: String?, displayStatus: String?) {
    val stages = lifecycleStages(kind)
    if (stages.isEmpty()) return
    val c = MizanTheme.colors
    val current = stages.indexOf(status ?: "")
    val terminal = if (current < 0) (status ?: "") else null
    val flag = terminal ?: displayStatus?.takeIf { it != status && (it == "Overdue" || it == "Expired") }
    MizanCard {
        Column {
            Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.Top) {
                stages.forEachIndexed { i, stage ->
                    if (i > 0) {
                        Box(Modifier.weight(1f).padding(top = 11.dp).height(3.dp).clip(RoundedCornerShape(2.dp))
                            .background(if (current >= i) c.green else c.border))
                    }
                    Column(horizontalAlignment = Alignment.CenterHorizontally) {
                        Box(Modifier.size(24.dp).clip(CircleShape)
                            .background(when { i < current -> c.green; i == current -> c.blue; else -> c.surfaceAlt }),
                            contentAlignment = Alignment.Center) {
                            if (i < current) Icon(Icons.Filled.Check, null, tint = c.onPrimary, modifier = Modifier.size(14.dp))
                        }
                        Spacer(Modifier.height(4.dp))
                        Text(stage, fontSize = 10.sp, fontWeight = if (i == current) FontWeight.Bold else FontWeight.Medium,
                            color = when { i < current -> c.greenDark; i == current -> c.ink; else -> c.inkSoft }, maxLines = 1)
                    }
                }
            }
            if (flag != null) {
                Spacer(Modifier.height(8.dp))
                Box(Modifier.clip(RoundedCornerShape(99.dp)).background(c.magentaSoft).padding(horizontal = 10.dp, vertical = 4.dp)) {
                    Text(flag, color = c.magentaDark, fontSize = 11.sp, fontWeight = FontWeight.Bold)
                }
            }
        }
    }
}
