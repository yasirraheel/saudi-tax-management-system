package com.shahabtech.mizan.ui.admin

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Contacts
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.alpha
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.google.gson.JsonArray
import com.google.gson.JsonObject
import com.shahabtech.mizan.data.ApiClient
import com.shahabtech.mizan.data.MizanViewModel
import com.shahabtech.mizan.data.dbl
import com.shahabtech.mizan.data.int
import com.shahabtech.mizan.data.jsonOf
import com.shahabtech.mizan.data.str
import com.shahabtech.mizan.theme.MizanTheme
import com.shahabtech.mizan.ui.components.BtnKind
import com.shahabtech.mizan.ui.components.KpiCard
import com.shahabtech.mizan.ui.components.LoadingBox
import com.shahabtech.mizan.ui.components.MizanButton
import com.shahabtech.mizan.ui.components.MizanCard
import com.shahabtech.mizan.ui.components.MizanDropdown
import com.shahabtech.mizan.ui.components.MizanEmptyState
import com.shahabtech.mizan.ui.components.MizanOutlineButton
import com.shahabtech.mizan.ui.components.MizanTextField
import com.shahabtech.mizan.ui.components.MizanDateField
import com.shahabtech.mizan.ui.components.StatusChip
import kotlinx.coroutines.launch

@Composable
fun AdminLeadsScreen(vm: MizanViewModel) {
    val c = MizanTheme.colors
    val ctx = LocalContext.current
    val scope = rememberCoroutineScope()
    var payload by remember { mutableStateOf<JsonObject?>(null) }
    var query by remember { mutableStateOf("") }
    var statusFilter by remember { mutableStateOf(0) }
    var cityFilter by remember { mutableStateOf(0) }
    var page by remember { mutableStateOf(1) }
    var busy by remember { mutableStateOf(false) }
    val listState = rememberLazyListState()

    // Form state (shared by add and edit)
    var formOpen by remember { mutableStateOf(false) }
    var editingId by remember { mutableStateOf<Int?>(null) }
    var fName by remember { mutableStateOf("") }
    var fPhone by remember { mutableStateOf("") }
    var fEmail by remember { mutableStateOf("") }
    var fWebsite by remember { mutableStateOf("") }
    var fCategory by remember { mutableStateOf("") }
    var fCity by remember { mutableStateOf("") }
    var fStatus by remember { mutableStateOf(0) }
    var fRating by remember { mutableStateOf("") }
    var fReviews by remember { mutableStateOf("") }
    var fAddress by remember { mutableStateOf("") }
    var fDescription by remember { mutableStateOf("") }
    var fServices by remember { mutableStateOf("") }
    var fMaps by remember { mutableStateOf("") }
    var fContacted by remember { mutableStateOf("") }
    var fFollowUp by remember { mutableStateOf("") }
    var fNotes by remember { mutableStateOf("") }

    suspend fun reload() {
        ApiClient.call { vm.api().adminLeads() }.fold(
            onSuccess = { payload = it.data },
            onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
    }
    LaunchedEffect(Unit) { reload() }
    // The add/edit form sits near the top of the list: when it opens from a card
    // further down, scroll it into view so the user lands on the form itself.
    LaunchedEffect(formOpen) {
        if (formOpen) listState.animateScrollToItem(6)
    }

    val p = payload
    if (p == null) { LoadingBox(); return }

    val statuses: List<Pair<String, String>> = (p.getAsJsonObject("statuses")?.entrySet()?.map { it.key to it.value.asString } ?: emptyList())
    val statusLabels = statuses.map { it.second }
    val cities: List<String> = (p.getAsJsonArray("cities") ?: JsonArray()).map { it.asString }
    val stats = p.getAsJsonObject("stats")
    val allLeads: List<JsonObject> = (p.getAsJsonArray("leads") ?: JsonArray()).map { it.asJsonObject }

    val filtered = allLeads.filter { l ->
        val q = query.trim()
        val matchQ = q.isEmpty() || l.str("business_name").contains(q, true) || l.str("phone").contains(q) || l.str("category").contains(q, true)
        val matchS = statusFilter == 0 || l.str("status") == statuses.getOrNull(statusFilter - 1)?.first
        val matchC = cityFilter == 0 || l.str("city") == cities.getOrNull(cityFilter - 1)
        matchQ && matchS && matchC
    }

    // Paged list, 20 leads at a time like the web module, never an endless scroll.
    val pageSize = 20
    val totalPages = maxOf(1, (filtered.size + pageSize - 1) / pageSize)
    val currentPage = page.coerceIn(1, totalPages)
    val paged = filtered.drop((currentPage - 1) * pageSize).take(pageSize)

    fun openForm(lead: JsonObject?) {
        editingId = lead?.int("id")
        fName = lead?.str("business_name") ?: ""
        fPhone = lead?.str("phone") ?: ""
        fEmail = lead?.str("email") ?: ""
        fWebsite = lead?.str("website") ?: ""
        fCategory = lead?.str("category") ?: ""
        fCity = lead?.str("city") ?: ""
        fStatus = statuses.indexOfFirst { it.first == (lead?.str("status") ?: "new") }.coerceAtLeast(0)
        fRating = lead?.let { if (it.has("rating") && !it.get("rating").isJsonNull) it.dbl("rating").toString() else "" } ?: ""
        fReviews = lead?.let { if (it.has("reviews_count") && !it.get("reviews_count").isJsonNull) "${it.int("reviews_count")}" else "" } ?: ""
        fAddress = lead?.str("address") ?: ""
        fDescription = lead?.str("description") ?: ""
        fServices = lead?.str("services") ?: ""
        fMaps = lead?.str("maps_url") ?: ""
        fContacted = lead?.str("contacted_at") ?: ""
        fFollowUp = lead?.str("follow_up_at") ?: ""
        fNotes = lead?.str("notes") ?: ""
        formOpen = true
    }

    fun saveForm() {
        if (fName.isBlank() || fPhone.isBlank()) { vm.showToast("Business name and phone are required.", ok = false); return }
        busy = true
        scope.launch {
            val body = jsonOf(
                "business_name" to fName.trim(), "phone" to fPhone.trim(),
                "email" to fEmail.trim().ifBlank { null }, "website" to fWebsite.trim().ifBlank { null },
                "category" to fCategory.trim().ifBlank { null }, "city" to fCity.trim().ifBlank { null },
                "status" to (statuses.getOrNull(fStatus)?.first ?: "new"),
                "rating" to fRating.toDoubleOrNull(), "reviews_count" to fReviews.toIntOrNull(),
                "address" to fAddress.trim().ifBlank { null }, "maps_url" to fMaps.trim().ifBlank { null },
                "description" to fDescription.trim().ifBlank { null }, "services" to fServices.trim().ifBlank { null },
                "source" to "Manual",
                "contacted_at" to fContacted.trim().ifBlank { null }, "follow_up_at" to fFollowUp.trim().ifBlank { null },
                "notes" to fNotes.trim().ifBlank { null })
            val result = if (editingId == null) ApiClient.call { vm.api().adminCreateLead(body) }
            else ApiClient.call { vm.api().adminUpdateLead(editingId!!, body) }
            result.fold(
                onSuccess = { vm.showToast(if (editingId == null) "Lead added." else "Lead updated."); formOpen = false; editingId = null; reload() },
                onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
            busy = false
        }
    }

    LazyColumn(Modifier.fillMaxSize().padding(16.dp), state = listState, verticalArrangement = Arrangement.spacedBy(12.dp)) {
        item {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                KpiCard("Total leads", "${stats?.int("total") ?: 0}", Modifier.weight(1f), accent = c.green)
                KpiCard("New", "${stats?.int("new") ?: 0}", Modifier.weight(1f), accent = c.gold)
            }
        }
        item {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                KpiCard("Contacted", "${stats?.int("contacted") ?: 0}", Modifier.weight(1f), accent = c.blue)
                KpiCard("Replied", "${stats?.int("replied") ?: 0}", Modifier.weight(1f), accent = c.lime)
            }
        }
        item { KpiCard("Deals done", "${stats?.int("deals") ?: 0}", Modifier.fillMaxWidth(), accent = c.magenta) }
        item {
            MizanTextField(query, { query = it; page = 1 }, "Search business, phone or category")
        }
        item {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                Column(Modifier.weight(1f)) {
                    MizanDropdown("Status", if (statusFilter == 0) "All statuses" else statusLabels.getOrNull(statusFilter - 1) ?: "", listOf("All statuses") + statusLabels, { statusFilter = it; page = 1 })
                }
                Column(Modifier.weight(1f)) {
                    MizanDropdown("City", if (cityFilter == 0) "All cities" else cities.getOrNull(cityFilter - 1) ?: "", listOf("All cities") + cities, { cityFilter = it; page = 1 })
                }
            }
        }
        item {
            MizanButton("+ Add lead", { openForm(null) }, Modifier.fillMaxWidth(), kind = BtnKind.Primary)
        }
        if (formOpen) {
            item {
                MizanCard {
                    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Text(if (editingId == null) "New lead" else "Edit lead", fontWeight = FontWeight.SemiBold, color = c.ink)
                        MizanTextField(fName, { fName = it }, "Business name *")
                        MizanTextField(fPhone, { fPhone = it }, "Phone / WhatsApp *")
                        MizanTextField(fEmail, { fEmail = it }, "Email")
                        MizanTextField(fWebsite, { fWebsite = it }, "Website")
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            Column(Modifier.weight(1f)) { MizanTextField(fCategory, { fCategory = it }, "Category") }
                            Column(Modifier.weight(1f)) { MizanTextField(fCity, { fCity = it }, "City") }
                        }
                        MizanDropdown("Status", statusLabels.getOrNull(fStatus) ?: "", statusLabels, { fStatus = it })
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            Column(Modifier.weight(1f)) { MizanTextField(fRating, { fRating = it }, "Rating", numeric = true) }
                            Column(Modifier.weight(1f)) { MizanTextField(fReviews, { fReviews = it }, "Reviews", numeric = true) }
                        }
                        MizanTextField(fAddress, { fAddress = it }, "Address")
                        MizanTextField(fDescription, { fDescription = it }, "Description", multiline = true)
                        MizanTextField(fServices, { fServices = it }, "Services (comma separated)", multiline = true)
                        MizanTextField(fMaps, { fMaps = it }, "Google Maps URL")
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            Column(Modifier.weight(1f)) { MizanDateField(fContacted, { fContacted = it }, "Contacted on") }
                            Column(Modifier.weight(1f)) { MizanDateField(fFollowUp, { fFollowUp = it }, "Follow up on") }
                        }
                        MizanTextField(fNotes, { fNotes = it }, "Notes", multiline = true)
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp, alignment = androidx.compose.ui.Alignment.End)) {
                            if (editingId != null) MizanOutlineButton("Delete", {
                                busy = true
                                scope.launch {
                                    ApiClient.call { vm.api().adminDeleteLead(editingId!!) }.fold(
                                        onSuccess = { vm.showToast("Lead removed."); formOpen = false; editingId = null; reload() },
                                        onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                                    busy = false
                                }
                            }, kind = BtnKind.Danger)
                            MizanOutlineButton("Cancel", { formOpen = false; editingId = null }, kind = BtnKind.Primary)
                            MizanButton(if (editingId == null) "Save lead" else "Save changes", { saveForm() }, kind = BtnKind.Confirm, loading = busy)
                        }
                    }
                }
            }
        }
        if (filtered.isEmpty()) {
            item { MizanEmptyState(Icons.Filled.Contacts, "No leads match", "Try a different search or filter, or add a lead.") }
        } else {
            items(paged) { lead ->
                MizanCard {
                    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text(lead.str("business_name"), fontWeight = FontWeight.Bold, color = c.ink, maxLines = 1, softWrap = false, overflow = TextOverflow.Ellipsis, modifier = Modifier.weight(1f))
                            StatusChip(lead.str("status_label"))
                        }
                        val sub = listOf(lead.str("category"), lead.str("city")).filter { it.isNotBlank() }.joinToString(" · ")
                        if (sub.isNotBlank()) Text(sub, color = c.inkSoft, fontSize = 12.sp)
                        Text(lead.str("phone"), color = c.ink, fontSize = 13.sp)
                        if (lead.str("email").isNotBlank()) Text(lead.str("email"), color = c.inkSoft, fontSize = 12.sp)
                        if (lead.has("rating") && !lead.get("rating").isJsonNull) {
                            val rc = if (lead.has("reviews_count") && !lead.get("reviews_count").isJsonNull) " · ${lead.int("reviews_count")} reviews" else ""
                            Text("Rating ${lead.dbl("rating")}$rc", color = c.inkSoft, fontSize = 12.sp)
                        }
                        if (lead.str("description").isNotBlank()) Text(lead.str("description"), color = c.inkSoft, fontSize = 12.sp, maxLines = 3, softWrap = true, overflow = TextOverflow.Ellipsis)
                        if (lead.str("services").isNotBlank()) Text(lead.str("services"), color = c.inkSoft, fontSize = 12.sp, maxLines = 2, softWrap = true, overflow = TextOverflow.Ellipsis)
                        MizanDropdown("Status", lead.str("status_label"), statusLabels, { idx ->
                            val key = statuses.getOrNull(idx)?.first ?: return@MizanDropdown
                            if (key != lead.str("status")) {
                                scope.launch {
                                    ApiClient.call { vm.api().adminLeadStatus(lead.int("id"), jsonOf("status" to key)) }.fold(
                                        onSuccess = { vm.showToast(it.get("message")?.asString ?: "Status updated."); reload() },
                                        onFailure = { vm.showToast(it.message ?: "Failed.", ok = false) })
                                }
                            }
                        })
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp, alignment = androidx.compose.ui.Alignment.End)) {
                            if (lead.str("maps_url").isNotBlank()) MizanOutlineButton("Maps", {
                                try {
                                    ctx.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(lead.str("maps_url"))))
                                } catch (e: Exception) {
                                    vm.showToast("Maps could not be opened.", ok = false)
                                }
                            }, kind = BtnKind.Primary)
                            if (lead.str("whatsapp_url").isNotBlank()) MizanOutlineButton("WhatsApp", {
                                try {
                                    ctx.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(lead.str("whatsapp_url"))))
                                } catch (e: Exception) {
                                    vm.showToast("WhatsApp could not be opened.", ok = false)
                                }
                            }, kind = BtnKind.Confirm)
                            MizanOutlineButton("Edit", { openForm(lead) }, kind = BtnKind.Primary)
                        }
                    }
                }
            }
        }
        if (filtered.isNotEmpty() && totalPages > 1) {
            item {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = androidx.compose.ui.Alignment.CenterVertically) {
                    MizanOutlineButton("Previous", { if (currentPage > 1) page = currentPage - 1 }, modifier = Modifier.alpha(if (currentPage > 1) 1f else 0.45f), kind = BtnKind.Primary)
                    Text("Page $currentPage of $totalPages · ${(currentPage - 1) * pageSize + 1} to ${minOf(currentPage * pageSize, filtered.size)} of ${filtered.size}", color = c.inkSoft, fontSize = 12.sp)
                    MizanOutlineButton("Next", { if (currentPage < totalPages) page = currentPage + 1 }, modifier = Modifier.alpha(if (currentPage < totalPages) 1f else 0.45f), kind = BtnKind.Primary)
                }
            }
        }
        item { Spacer(Modifier.height(4.dp)) }
    }
}
