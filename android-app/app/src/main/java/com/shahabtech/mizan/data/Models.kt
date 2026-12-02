package com.shahabtech.mizan.data

import com.google.gson.JsonObject
import com.google.gson.annotations.SerializedName

data class LoginResponse(val token: String?, val user: UserInfo?, val message: String?)
data class UserInfo(
    val id: Int?, val name: String?, val email: String?, val role: String?,
    val company: CompanyInfo?
)
data class CompanyInfo(val id: Int?, val name: String?, @SerializedName("vat_number") val vatNumber: String?, val plan: String?)

data class ListResponse<T>(val data: List<T>?)
data class ObjectResponse<T>(val data: T?, val message: String?)

data class DocLine(
    val id: Int? = null,
    @SerializedName("item_id") val itemId: Int? = null,
    val item: String? = null,
    val description: String? = null,
    val quantity: Double = 0.0,
    val rate: Double = 0.0,
    @SerializedName("discount_pct") val discountPct: Double = 0.0,
    @SerializedName("tax_id") val taxId: Int? = null,
    @SerializedName("tax_rate") val taxRate: Double = 0.0,
    @SerializedName("tax_name") val taxName: String? = null,
    val net: Double = 0.0,
    val tax: Double = 0.0,
    val total: Double = 0.0
)

data class FatooraInfo(
    val uuid: String?, val icv: Int?, val hash: String?, val status: String?, val qr: String?
)

data class Doc(
    val id: Int?,
    val number: String?,
    @SerializedName("contact_id") val contactId: Int?,
    val contact: String?,
    val date: String?,
    @SerializedName("due_date") val dueDate: String?,
    @SerializedName("expiry_date") val expiryDate: String?,
    val status: String?,
    @SerializedName("display_status") val displayStatus: String?,
    val net: Double = 0.0,
    val vat: Double = 0.0,
    val gross: Double = 0.0,
    val notes: String?,
    @SerializedName("balance_due") val balanceDue: Double?,
    @SerializedName("amount_paid") val amountPaid: Double?,
    @SerializedName("credit_applied") val creditApplied: Double?,
    @SerializedName("tax_mode") val taxMode: String?,
    @SerializedName("invoice_kind") val invoiceKind: String?,
    @SerializedName("transaction_type") val transactionType: String?,
    @SerializedName("discount_level") val discountLevel: String?,
    @SerializedName("discount_pct") val discountPct: Double?,
    @SerializedName("discount_amount") val discountAmount: Double?,
    @SerializedName("discount_after_tax") val discountAfterTax: Boolean?,
    val reason: String?,
    val balance: Double?,
    @SerializedName("invoice_number") val invoiceNumber: String?,
    val reference: String?,
    val fatoora: FatooraInfo?,
    val lines: List<DocLine>?,
    val payments: List<PaymentRow>?
)

data class PaymentRow(
    val id: Int?, val date: String?, val amount: Double = 0.0, val mode: String?,
    val contact: String?, val reference: String?, val notes: String?,
    val document: String?, @SerializedName("bank_account") val bankAccount: String?,
    val number: String?, val unused: Double = 0.0,
    @SerializedName("bank_charges") val bankCharges: Double = 0.0,
    val documents: List<String>?
)

data class ItemRow(
    val id: Int?, val name: String?, val sku: String?, val description: String?,
    val unit: String?, val rate: Double = 0.0, val type: String?,
    @SerializedName("name_ar") val nameAr: String?,
    @SerializedName("purchase_description") val purchaseDescription: String?,
    @SerializedName("cost_price") val costPrice: Double = 0.0,
    @SerializedName("sales_info") val salesInfo: Boolean?,
    @SerializedName("purchase_info") val purchaseInfo: Boolean?,
    @SerializedName("sales_account_id") val salesAccountId: Int?,
    @SerializedName("purchase_account_id") val purchaseAccountId: Int?,
    @SerializedName("preferred_vendor_id") val preferredVendorId: Int?,
    @SerializedName("is_digital_service") val isDigitalService: Boolean?,
    @SerializedName("tax_id") val taxId: Int?, @SerializedName("tax_name") val taxName: String?,
    @SerializedName("is_active") val isActive: Boolean?
)

data class ContactRow(
    val id: Int?, val name: String?, val type: String?, val email: String?, val phone: String?,
    @SerializedName("vat_number") val vatNumber: String?, val city: String?, val street: String?,
    @SerializedName("building_number") val buildingNumber: String?, val district: String?,
    @SerializedName("postal_code") val postalCode: String?, val notes: String?,
    @SerializedName("display_name") val displayName: String?,
    @SerializedName("entity_type") val entityType: String?,
    val mobile: String?, val website: String?,
    @SerializedName("tax_treatment") val taxTreatment: String?,
    @SerializedName("supply_place") val supplyPlace: String?,
    @SerializedName("buyer_id_type") val buyerIdType: String?,
    @SerializedName("buyer_id_value") val buyerIdValue: String?,
    val currency: String?,
    @SerializedName("opening_balance") val openingBalance: Double = 0.0,
    @SerializedName("payment_terms") val paymentTerms: String?,
    @SerializedName("portal_enabled") val portalEnabled: Boolean?,
    val language: String?, val status: String?,
    val outstanding: Double = 0.0,
    @SerializedName("unused_credits") val unusedCredits: Double = 0.0
)

data class ProjectTaskRow(val id: Int?, val name: String?, val rate: Double?, val billable: Boolean?)

data class ProjectRow(
    val id: Int?, val name: String?, val code: String?,
    @SerializedName("contact_id") val contactId: Int?, val customer: String?,
    @SerializedName("billing_method") val billingMethod: String?,
    @SerializedName("billing_amount") val billingAmount: Double = 0.0,
    val status: String?,
    @SerializedName("hours_logged") val hoursLogged: Double = 0.0,
    @SerializedName("billed_value") val billedValue: Double = 0.0,
    val tasks: List<ProjectTaskRow>?
)

data class TimesheetRow(
    val id: Int?, val date: String?, val project: String?,
    @SerializedName("project_id") val projectId: Int?, val task: String?,
    @SerializedName("task_id") val taskId: Int?,
    val user: String?, val minutes: Int = 0, val hours: Double = 0.0,
    val billable: Boolean?, val status: String?, val notes: String?
)

data class BudgetAccountRow(
    @SerializedName("account_id") val accountId: Int?, val total: Double = 0.0
)

data class BudgetRow(
    val id: Int?, val name: String?,
    @SerializedName("fiscal_year") val fiscalYear: Int?, val period: String?,
    val accounts: List<BudgetAccountRow>?
)

data class DocumentFileRow(
    val id: Int?, val name: String?, val folder: String?, val type: String?,
    val size: Long = 0,
    @SerializedName("uploaded_by") val uploadedBy: String?,
    @SerializedName("uploaded_on") val uploadedOn: String?
)

data class TaxRow(
    val id: Int?, val name: String?, val rate: Double = 0.0,
    @SerializedName("is_default") val isDefault: Boolean?, @SerializedName("is_active") val isActive: Boolean?
)

data class ExpenseRow(
    val id: Int?, val number: String?, @SerializedName("paid_to") val paidTo: String?,
    val date: String?, val category: String?, val net: Double = 0.0, val vat: Double = 0.0,
    val gross: Double = 0.0, @SerializedName("tax_id") val taxId: Int?, val status: String?, val checked: Boolean?
)

data class BankAccountRow(
    val id: Int?, @SerializedName("bank_name") val bankName: String?, val type: String?,
    @SerializedName("account_last4") val last4: String?,
    @SerializedName("opening_balance") val openingBalance: Double = 0.0,
    val balance: Double = 0.0, val pending: Int = 0
)

data class BankTxnRow(
    val id: Int?, val date: String?, val description: String?, val amount: Double = 0.0,
    val category: String?, val source: String?, val counted: Boolean?,
    @SerializedName("matched_ref") val matchedRef: String?, @SerializedName("payment_id") val paymentId: Int?
)

data class BankTxnsResponse(val account: BankAccountRow?, val data: List<BankTxnRow>?)

data class ChartRow(
    val id: Int?, val name: String?, val type: String?, val code: String?,
    val debit: Double = 0.0, val credit: Double = 0.0, val balance: Double = 0.0
)

data class RecurringRow(
    val id: Int?, val name: String?, val type: String?, @SerializedName("type_label") val typeLabel: String?,
    @SerializedName("contact_id") val contactId: Int?, val contact: String?,
    @SerializedName("paid_to") val paidTo: String?, val category: String?,
    @SerializedName("gross_amount") val grossAmount: Double?,
    @SerializedName("frequency_label") val frequencyLabel: String?,
    @SerializedName("frequency_unit") val frequencyUnit: String?,
    @SerializedName("frequency_every") val frequencyEvery: Int?,
    @SerializedName("starts_on") val startsOn: String?, @SerializedName("next_run_on") val nextRunOn: String?,
    @SerializedName("ends_on") val endsOn: String?,
    @SerializedName("occurrences_limit") val occurrencesLimit: Int?,
    @SerializedName("occurrences_done") val occurrencesDone: Int?,
    @SerializedName("last_document_number") val lastDocument: String?,
    val status: String?, val lines: List<JsonObject>?
)
