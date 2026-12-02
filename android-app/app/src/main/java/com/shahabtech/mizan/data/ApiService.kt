package com.shahabtech.mizan.data

import com.google.gson.JsonObject
import okhttp3.MultipartBody
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.Multipart
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Part
import retrofit2.http.Path
import retrofit2.http.Query

/** Every endpoint of the Mizan API (routes/api.php in the web app). */
interface ApiService {
    // Auth
    @POST("auth/login") suspend fun login(@Body body: JsonObject): LoginResponse
    @POST("admin/auth/login") suspend fun adminLogin(@Body body: JsonObject): LoginResponse
    @GET("auth/me") suspend fun me(): JsonObject
    @POST("auth/logout") suspend fun logout(): JsonObject

    // Dashboard + settings
    @GET("dashboard") suspend fun dashboard(@Query("period") period: String): ObjectResponse<JsonObject>
    @GET("settings") suspend fun settings(): ObjectResponse<JsonObject>
    @PUT("settings") suspend fun updateSettings(@Body body: JsonObject): ObjectResponse<JsonObject>
    @POST("settings/fatoora/keys") suspend fun fatooraKeys(): JsonObject
    @POST("settings/fatoora/compliance") suspend fun fatooraCompliance(@Body body: JsonObject): JsonObject
    @POST("settings/fatoora/compliance-check") suspend fun fatooraComplianceCheck(): JsonObject
    @POST("settings/fatoora/production") suspend fun fatooraProduction(): JsonObject

    // Documents (invoices, bills, credit notes, vendor credits, quotes, challans)
    @GET("invoices") suspend fun invoices(): ListResponse<Doc>
    @POST("invoices") suspend fun createInvoice(@Body body: JsonObject): ObjectResponse<Doc>
    @GET("invoices/{n}") suspend fun invoice(@Path("n") n: String): ObjectResponse<Doc>
    @PUT("invoices/{n}") suspend fun updateInvoice(@Path("n") n: String, @Body body: JsonObject): ObjectResponse<Doc>
    @DELETE("invoices/{n}") suspend fun deleteInvoice(@Path("n") n: String): JsonObject
    @POST("invoices/{n}/mark-sent") suspend fun markInvoiceSent(@Path("n") n: String): ObjectResponse<Doc>
    @POST("invoices/{n}/fatoora/send") suspend fun sendInvoice(@Path("n") n: String): JsonObject
    @POST("invoices/{n}/email") suspend fun emailInvoice(@Path("n") n: String): JsonObject

    @GET("bills") suspend fun bills(): ListResponse<Doc>
    @POST("bills") suspend fun createBill(@Body body: JsonObject): ObjectResponse<Doc>
    @GET("bills/{n}") suspend fun bill(@Path("n") n: String): ObjectResponse<Doc>
    @PUT("bills/{n}") suspend fun updateBill(@Path("n") n: String, @Body body: JsonObject): ObjectResponse<Doc>
    @DELETE("bills/{n}") suspend fun deleteBill(@Path("n") n: String): JsonObject
    @POST("bills/{n}/mark-open") suspend fun markBillOpen(@Path("n") n: String): ObjectResponse<Doc>

    @GET("credit-notes") suspend fun creditNotes(): ListResponse<Doc>
    @POST("credit-notes") suspend fun createCreditNote(@Body body: JsonObject): ObjectResponse<Doc>
    @GET("credit-notes/{n}") suspend fun creditNote(@Path("n") n: String): ObjectResponse<Doc>
    @DELETE("credit-notes/{n}") suspend fun deleteCreditNote(@Path("n") n: String): JsonObject
    @POST("credit-notes/{n}/apply") suspend fun applyCreditNote(@Path("n") n: String, @Body body: JsonObject): ObjectResponse<Doc>
    @POST("credit-notes/{n}/fatoora/send") suspend fun sendCreditNote(@Path("n") n: String): JsonObject

    @GET("vendor-credits") suspend fun vendorCredits(): ListResponse<Doc>
    @POST("vendor-credits") suspend fun createVendorCredit(@Body body: JsonObject): ObjectResponse<Doc>
    @GET("vendor-credits/{n}") suspend fun vendorCredit(@Path("n") n: String): ObjectResponse<Doc>
    @DELETE("vendor-credits/{n}") suspend fun deleteVendorCredit(@Path("n") n: String): JsonObject
    @POST("vendor-credits/{n}/apply") suspend fun applyVendorCredit(@Path("n") n: String, @Body body: JsonObject): ObjectResponse<Doc>

    @GET("quotes") suspend fun quotes(): ListResponse<Doc>
    @POST("quotes") suspend fun createQuote(@Body body: JsonObject): ObjectResponse<Doc>
    @GET("quotes/{n}") suspend fun quote(@Path("n") n: String): ObjectResponse<Doc>
    @PUT("quotes/{n}") suspend fun updateQuote(@Path("n") n: String, @Body body: JsonObject): ObjectResponse<Doc>
    @DELETE("quotes/{n}") suspend fun deleteQuote(@Path("n") n: String): JsonObject
    @POST("quotes/{n}/{action}") suspend fun quoteAction(@Path("n") n: String, @Path("action") action: String): JsonObject

    @GET("challans") suspend fun challans(): ListResponse<Doc>
    @POST("challans") suspend fun createChallan(@Body body: JsonObject): ObjectResponse<Doc>
    @GET("challans/{n}") suspend fun challan(@Path("n") n: String): ObjectResponse<Doc>
    @PUT("challans/{n}") suspend fun updateChallan(@Path("n") n: String, @Body body: JsonObject): ObjectResponse<Doc>
    @DELETE("challans/{n}") suspend fun deleteChallan(@Path("n") n: String): JsonObject
    @POST("challans/{n}/{action}") suspend fun challanAction(@Path("n") n: String, @Path("action") action: String): JsonObject

    // Payments
    @GET("payments/{type}") suspend fun payments(@Path("type") type: String): ListResponse<PaymentRow>
    @POST("payments") suspend fun createPayment(@Body body: JsonObject): JsonObject
    @DELETE("payments/{id}") suspend fun deletePayment(@Path("id") id: Int): JsonObject

    // Catalog
    @GET("items") suspend fun items(): ListResponse<ItemRow>
    @POST("items") suspend fun createItem(@Body body: JsonObject): ObjectResponse<ItemRow>
    @PUT("items/{id}") suspend fun updateItem(@Path("id") id: Int, @Body body: JsonObject): ObjectResponse<ItemRow>
    @DELETE("items/{id}") suspend fun deleteItem(@Path("id") id: Int): JsonObject

    @GET("contacts") suspend fun contacts(): ListResponse<ContactRow>
    @POST("contacts") suspend fun createContact(@Body body: JsonObject): ObjectResponse<ContactRow>
    @PUT("contacts/{id}") suspend fun updateContact(@Path("id") id: Int, @Body body: JsonObject): ObjectResponse<ContactRow>
    @DELETE("contacts/{id}") suspend fun deleteContact(@Path("id") id: Int): JsonObject

    @GET("taxes") suspend fun taxes(): ListResponse<TaxRow>
    @POST("taxes") suspend fun createTax(@Body body: JsonObject): ObjectResponse<TaxRow>
    @PUT("taxes/{id}") suspend fun updateTax(@Path("id") id: Int, @Body body: JsonObject): ObjectResponse<TaxRow>
    @DELETE("taxes/{id}") suspend fun deleteTax(@Path("id") id: Int): JsonObject

    @GET("expenses") suspend fun expenses(): ListResponse<ExpenseRow>
    @POST("expenses") suspend fun createExpense(@Body body: JsonObject): JsonObject
    @PUT("expenses/{n}") suspend fun updateExpense(@Path("n") n: String, @Body body: JsonObject): JsonObject
    @DELETE("expenses/{n}") suspend fun deleteExpense(@Path("n") n: String): JsonObject
    @POST("expenses/{n}/check") suspend fun checkExpense(@Path("n") n: String): JsonObject

    // Banking
    @GET("banking/accounts") suspend fun bankAccounts(): ListResponse<BankAccountRow>
    @POST("banking/accounts") suspend fun createBankAccount(@Body body: JsonObject): ObjectResponse<BankAccountRow>
    @PUT("banking/accounts/{id}") suspend fun updateBankAccount(@Path("id") id: Int, @Body body: JsonObject): ObjectResponse<BankAccountRow>
    @DELETE("banking/accounts/{id}") suspend fun deleteBankAccount(@Path("id") id: Int): JsonObject
    @GET("banking/accounts/{id}/transactions") suspend fun bankTxns(@Path("id") id: Int): BankTxnsResponse
    @POST("banking/accounts/{id}/transactions") suspend fun createBankTxn(@Path("id") id: Int, @Body body: JsonObject): ObjectResponse<BankTxnRow>
    @POST("banking/accounts/{id}/reconcile") suspend fun reconcile(@Path("id") id: Int, @Body body: JsonObject): JsonObject
    @Multipart @POST("banking/accounts/{id}/import") suspend fun importCsv(@Path("id") id: Int, @Part file: MultipartBody.Part): JsonObject
    @POST("banking/transactions/{id}/categorize") suspend fun categorize(@Path("id") id: Int, @Body body: JsonObject): ObjectResponse<BankTxnRow>
    @POST("banking/transactions/{id}/uncategorize") suspend fun uncategorize(@Path("id") id: Int): ObjectResponse<BankTxnRow>
    @POST("banking/transactions/{id}/match") suspend fun matchTxn(@Path("id") id: Int, @Body body: JsonObject): ObjectResponse<BankTxnRow>
    @POST("banking/transactions/{id}/unmatch") suspend fun unmatchTxn(@Path("id") id: Int): ObjectResponse<BankTxnRow>
    @DELETE("banking/transactions/{id}") suspend fun deleteBankTxn(@Path("id") id: Int): JsonObject

    // Accounting
    @GET("accounting/chart") suspend fun chart(): ListResponse<ChartRow>
    @GET("accounting/accounts/{id}/ledger") suspend fun ledger(@Path("id") id: Int): JsonObject
    @GET("accounting/journals") suspend fun journals(): ListResponse<JsonObject>
    @POST("accounting/journals") suspend fun createJournal(@Body body: JsonObject): JsonObject
    @DELETE("accounting/journals/{id}") suspend fun deleteJournal(@Path("id") id: Int): JsonObject
    @GET("accounting/trial-balance") suspend fun trialBalance(): JsonObject

    // VAT + reports
    @GET("vat/current") suspend fun vatCurrent(@Query("start") start: String, @Query("end") end: String): ObjectResponse<JsonObject>
    @GET("vat/returns") suspend fun vatReturns(): ListResponse<JsonObject>
    @POST("vat/returns") suspend fun saveVatReturn(@Body body: JsonObject): JsonObject
    @POST("vat/returns/{id}/file") suspend fun fileVatReturn(@Path("id") id: Int): JsonObject
    @POST("vat/returns/{id}/reopen") suspend fun reopenVatReturn(@Path("id") id: Int): JsonObject
    @GET("reports") suspend fun reports(): ListResponse<JsonObject>
    @GET("reports/{slug}") suspend fun report(@Path("slug") slug: String): ObjectResponse<JsonObject>

    // Recurring
    @GET("recurring") suspend fun recurring(): ListResponse<RecurringRow>
    @POST("recurring") suspend fun createRecurring(@Body body: JsonObject): ObjectResponse<RecurringRow>
    @PUT("recurring/{id}") suspend fun updateRecurring(@Path("id") id: Int, @Body body: JsonObject): ObjectResponse<RecurringRow>
    @DELETE("recurring/{id}") suspend fun deleteRecurring(@Path("id") id: Int): JsonObject
    @POST("recurring/{id}/pause") suspend fun pauseRecurring(@Path("id") id: Int): ObjectResponse<RecurringRow>
    @POST("recurring/{id}/resume") suspend fun resumeRecurring(@Path("id") id: Int): ObjectResponse<RecurringRow>
    @POST("recurring/{id}/generate") suspend fun generateRecurring(@Path("id") id: Int): JsonObject
    @POST("recurring/run-due") suspend fun runDueRecurring(): JsonObject

    // Time tracking, budgets and documents
    @GET("projects") suspend fun projects(): ListResponse<ProjectRow>
    @POST("projects") suspend fun createProject(@Body body: JsonObject): JsonObject
    @PUT("projects/{id}") suspend fun updateProject(@Path("id") id: Int, @Body body: JsonObject): JsonObject
    @GET("timesheets") suspend fun timesheets(): ListResponse<TimesheetRow>
    @POST("timesheets") suspend fun createTimesheet(@Body body: JsonObject): JsonObject
    @PUT("timesheets/{id}") suspend fun updateTimesheet(@Path("id") id: Int, @Body body: JsonObject): JsonObject
    @GET("budgets") suspend fun budgets(): ListResponse<BudgetRow>
    @GET("documents") suspend fun documents(): ListResponse<DocumentFileRow>

    // Company users + subscription
    @GET("users") suspend fun users(): ListResponse<JsonObject>
    @POST("users") suspend fun createUser(@Body body: JsonObject): JsonObject
    @PUT("users/{id}") suspend fun updateUser(@Path("id") id: Int, @Body body: JsonObject): JsonObject
    @DELETE("users/{id}") suspend fun deleteUser(@Path("id") id: Int): JsonObject
    @GET("subscription") suspend fun subscription(): ObjectResponse<JsonObject>
    @PUT("subscription") suspend fun switchPlan(@Body body: JsonObject): JsonObject

    // Platform admin
    @GET("admin/dashboard") suspend fun adminDashboard(): ObjectResponse<JsonObject>
    @GET("admin/tenants") suspend fun adminTenants(): ListResponse<JsonObject>
    @POST("admin/tenants") suspend fun adminCreateTenant(@Body body: JsonObject): JsonObject
    @PUT("admin/tenants/{id}") suspend fun adminUpdateTenant(@Path("id") id: Int, @Body body: JsonObject): JsonObject
    @GET("admin/users") suspend fun adminUsers(): ListResponse<JsonObject>
    @PUT("admin/users/{id}") suspend fun adminUpdateUser(@Path("id") id: Int, @Body body: JsonObject): JsonObject
    @GET("admin/plans") suspend fun adminPlans(): ListResponse<JsonObject>
    @POST("admin/plans") suspend fun adminCreatePlan(@Body body: JsonObject): JsonObject
    @PUT("admin/plans/{name}") suspend fun adminUpdatePlan(@Path("name") name: String, @Body body: JsonObject): JsonObject
    @DELETE("admin/plans/{name}") suspend fun adminDeletePlan(@Path("name") name: String): JsonObject
    @GET("admin/content") suspend fun adminContent(): ObjectResponse<JsonObject>
    @PUT("admin/content") suspend fun adminUpdateContent(@Body body: JsonObject): JsonObject
    @GET("admin/settings") suspend fun adminSettings(): ObjectResponse<JsonObject>
    @PUT("admin/settings") suspend fun adminUpdateSettings(@Body body: JsonObject): JsonObject
    @GET("admin/leads") suspend fun adminLeads(): ObjectResponse<JsonObject>
    @POST("admin/leads") suspend fun adminCreateLead(@Body body: JsonObject): JsonObject
    @PUT("admin/leads/{id}") suspend fun adminUpdateLead(@Path("id") id: Int, @Body body: JsonObject): JsonObject
    @PUT("admin/leads/{id}/status") suspend fun adminLeadStatus(@Path("id") id: Int, @Body body: JsonObject): JsonObject
    @DELETE("admin/leads/{id}") suspend fun adminDeleteLead(@Path("id") id: Int): JsonObject
}
