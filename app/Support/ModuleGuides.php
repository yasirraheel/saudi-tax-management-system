<?php

namespace App\Support;

/**
 * In-app module guides, shown at the bottom of every module view.
 * Content is original guidance for this product, in English and Arabic.
 * Structure per language: title, intro, fields [name, detail], pros, cons, tip.
 */
class ModuleGuides
{
    public static function get(string $key): ?array
    {
        $all = self::all();
        return $all[$key] ?? null;
    }

    public static function all(): array
    {
        return [

        'dashboard' => [
            'en' => [
                'title' => 'Dashboard guide',
                'intro' => 'The dashboard is the company health screen. It reads the same live books as every other module, so nothing here is typed by hand: if a number looks wrong, the mistake is in a document, not on this screen.',
                'fields' => [
                    ['Cash received', 'Money actually collected on invoices in the period. This is the cash view: an invoice only counts here once a payment is recorded against it.'],
                    ['Accrual revenue', 'Sales from invoices when they are issued, whether the customer has paid or not. Comparing this with cash received shows how much of your sales is still stuck as credit.'],
                    ['Receivables open', 'The total customers still owe you right now. Click through to Sales and Payments Received to chase it.'],
                    ['Net VAT estimate', 'Output VAT minus input VAT so far. It is an early warning of what the VAT return will ask for, not the return itself. The real figures are the 16 boxes in the VAT module.'],
                    ['Review queue', 'Work waiting for a human: draft documents, expenses waiting for their VAT check, and uncategorized bank lines. A clean business keeps this at zero.'],
                    ['Receivables aging', 'Open customer balances grouped by how old they are. The older a balance, the less likely it is to be collected, and VAT was already charged on the sale even if the money never arrives.'],
                ],
                'pros' => [
                    'One screen shows cash, sales, debts and the coming VAT bill together.',
                    'The review queue stops half finished work from being forgotten.',
                    'Aging makes slow paying customers visible before they become bad debts.',
                ],
                'cons' => [
                    'The VAT figure here is only an estimate. Filing from this screen instead of the VAT module would be a serious mistake.',
                    'Everything depends on documents being entered on time. Late entry makes the dashboard describe last month, not today.',
                ],
                'tip' => 'Open the dashboard every morning and clear the review queue first. Ten minutes daily is cheaper than a weekend of catching up at return time.',
            ],
            'ar' => [
                'title' => 'دليل لوحة المعلومات',
                'intro' => 'لوحة المعلومات هي شاشة صحة الشركة. تقرأ نفس الدفاتر الحية التي تقرأها بقية الوحدات، فلا شيء هنا يُكتب يدويًا: إذا بدا رقم ما خاطئًا فالخطأ في مستند ما، وليس في هذه الشاشة.',
                'fields' => [
                    ['المقبوضات النقدية', 'الأموال التي حُصّلت فعليًا من الفواتير خلال الفترة. هذه هي النظرة النقدية: لا تُحتسب الفاتورة هنا إلا بعد تسجيل دفعة مقابلها.'],
                    ['إيراد الاستحقاق', 'المبيعات من الفواتير عند إصدارها، سواء دفع العميل أم لم يدفع. مقارنته بالمقبوضات النقدية تُظهر كم من مبيعاتك ما زال عالقًا كدين.'],
                    ['الذمم المفتوحة', 'إجمالي ما يدين به العملاء لك الآن. انتقل إلى المبيعات والمدفوعات المستلمة لمتابعته.'],
                    ['تقدير صافي الضريبة', 'ضريبة المخرجات ناقص ضريبة المدخلات حتى الآن. هو إنذار مبكر بما سيطلبه الإقرار الضريبي، وليس الإقرار نفسه. الأرقام الحقيقية هي الخانات الست عشرة في وحدة الضريبة.'],
                    ['قائمة المراجعة', 'أعمال تنتظر الإنسان: مستندات مسودة، ومصروفات تنتظر فحص الضريبة، وسطور بنكية غير مصنفة. العمل النظيف يُبقي هذه القائمة عند الصفر.'],
                    ['أعمار الذمم', 'أرصدة العملاء المفتوحة مجمعة حسب عمرها. كلما قَدُم الرصيد قلّ احتمال تحصيله، والضريبة حُسبت على البيع أصلًا حتى لو لم يصل المال أبدًا.'],
                ],
                'pros' => [
                    'شاشة واحدة تُظهر النقد والمبيعات والديون وفواتير الضريبة القادمة معًا.',
                    'قائمة المراجعة تمنع نسيان الأعمال نصف المنتهية.',
                    'الأعمار تجعل العملاء بطيئي الدفع ظاهرين قبل أن يصبحوا ديونًا معدومة.',
                ],
                'cons' => [
                    'رقم الضريبة هنا تقدير فقط. تقديم الإقرار من هذه الشاشة بدل وحدة الضريبة خطأ جسيم.',
                    'كل شيء يعتمد على إدخال المستندات في وقتها. الإدخال المتأخر يجعل اللوحة تصف الشهر الماضي لا اليوم.',
                ],
                'tip' => 'افتح اللوحة كل صباح وصفِّ قائمة المراجعة أولًا. عشر دقائق يوميًا أرخص من عطلة نهاية أسبوع للحاق بالعمل وقت الإقرار.',
            ],
        ],

        'items' => [
            'en' => [
                'title' => 'Items guide',
                'intro' => 'Items are the products and services you buy and sell. Every invoice, bill, quote and credit note line starts here, so a mistake in an item quietly repeats on every document that uses it. Set each item up once, carefully.',
                'fields' => [
                    ['Item name', 'The name customers see on invoices and the name your team searches for. Keep it short and exactly as it should print.'],
                    ['Name in Arabic (optional)', 'Used on Arabic documents. If it is empty, the English name is printed instead.'],
                    ['Type', 'Goods for physical products, Service for work you sell by time or job. It is a reporting split and does not change the tax by itself.'],
                    ['Unit (optional)', 'How the item is counted: piece, hour, roll, kilogram. It prints next to the quantity on documents.'],
                    ['Selling price (SAR)', 'The default rate filled in when this item is added to an invoice, quote or credit note. It can still be changed on the document itself.'],
                    ['Cost price (SAR)', 'The default rate filled in when this item is added to a bill or vendor credit. Keeping it current keeps purchase figures honest.'],
                    ['Sales description', 'Text copied into the line description on sales documents. Good for standard wording about what the price includes.'],
                    ['Purchase description', 'Text copied into the line description on purchase documents.'],
                    ['Status', 'Inactive items disappear from the item pickers on new documents, but old documents keep showing them. Prefer inactive over deleting so history stays readable.'],
                    ['Sales Information (on or off)', 'Switch it off for things you only buy and never sell. When it is on, the section below it applies to sales documents.'],
                    ['Account (sales)', 'The income account this item posts to when sold. Leave it on the default Sales account unless your accountant wants a separate income line for it.'],
                    ['Tax (item default)', 'The tax filled in automatically when this item is picked on a document line. It can still be changed on the document, but the default stops the wrong rate being picked by hand every time.'],
                    ['Purchase Information (on or off)', 'Switch it off for things you only sell and never buy. When it is on, the section below it applies to purchase documents.'],
                    ['Account (purchase)', 'The expense or cost account this item posts to when bought. The default is Cost of Goods Sold.'],
                    ['Preferred vendor', 'The supplier you normally buy this item from. It is a reminder on the item and shows on the item page.'],
                    ['It is a digital service', 'Shown only for services. Marks the item as delivered electronically, which matters for place of supply questions on cross border sales.'],
                ],
                'pros' => [
                    'Documents are filled in seconds because price and description come from the item.',
                    'Consistent names mean reports by item actually mean something.',
                    'One correction here improves every future document.',
                ],
                'cons' => [
                    'There is no stock quantity tracking in Mizan today, so the warehouse count must be kept outside the system.',
                    'Changing a price here does not change documents already created. They keep the price they were saved with.',
                    'Stock quantities are still not tracked, and an item tax is only a default: a user can override it on a document line, so spot check real invoices.',
                ],
                'tip' => 'Create the item exactly as it should appear on a customer invoice, then make a test invoice with it and read the PDF before using it for real.',
            ],
            'ar' => [
                'title' => 'دليل الأصناف',
                'intro' => 'الأصناف هي المنتجات والخدمات التي تشتريها وتبيعها. كل سطر في فاتورة أو سند أو عرض سعر أو إشعار يبدأ من هنا، فالخطأ في الصنف يتكرر بهدوء في كل مستند يستخدمه. جهّز كل صنف مرة واحدة وبعناية.',
                'fields' => [
                    ['اسم الصنف', 'الاسم الذي يراه العملاء على الفواتير ويبحث عنه فريقك. اجعله قصيرًا وبنفس الصيغة التي يجب أن تُطبع.'],
                    ['الاسم بالعربية (اختياري)', 'يُستخدم في المستندات العربية. إذا كان فارغًا يُطبع الاسم الإنجليزي بدلًا منه.'],
                    ['النوع', 'سلع للمنتجات المادية، وخدمة للأعمال التي تباع بالوقت أو بالمهمة. هو تقسيم للتقارير ولا يغيّر الضريبة بحد ذاته.'],
                    ['الوحدة (اختياري)', 'كيف يُعدّ الصنف: قطعة، ساعة، لفة، كيلوغرام. تُطبع بجانب الكمية في المستندات.'],
                    ['سعر البيع (ريال)', 'السعر الافتراضي الذي يُملأ عند إضافة الصنف إلى فاتورة أو عرض سعر أو إشعار دائن. ويمكن تغييره على المستند نفسه.'],
                    ['سعر التكلفة (ريال)', 'السعر الافتراضي الذي يُملأ عند إضافة الصنف إلى فاتورة مشتريات أو إشعار مورد. إبقاؤه محدثًا يجعل أرقام المشتريات صادقة.'],
                    ['وصف البيع', 'نص يُنسخ إلى وصف السطر في مستندات البيع. مفيد لصياغة موحدة حول ما يشمله السعر.'],
                    ['وصف الشراء', 'نص يُنسخ إلى وصف السطر في مستندات الشراء.'],
                    ['الحالة', 'الأصناف غير النشطة تختفي من قوائم الاختيار في المستندات الجديدة، لكن المستندات القديمة تبقى تُظهرها. فضّل التعطيل على الحذف لتبقى السجلات مقروءة.'],
                    ['معلومات البيع (تشغيل أو إيقاف)', 'أوقفها للأشياء التي تشتريها فقط ولا تبيعها أبدًا. عند تشغيلها تنطبق الحقول أسفلها على مستندات البيع.'],
                    ['الحساب (البيع)', 'حساب الدخل الذي يُرحّل إليه هذا الصنف عند بيعه. اتركه على حساب المبيعات الافتراضي ما لم يرد محاسبك سطر دخل منفصلًا له.'],
                    ['الضريبة (افتراضي الصنف)', 'الضريبة التي تُملأ تلقائيًا عند اختيار هذا الصنف في سطر مستند. يمكن تغييرها على المستند، لكن الافتراضي يمنع اختيار النسبة الخاطئة يدويًا كل مرة.'],
                    ['معلومات الشراء (تشغيل أو إيقاف)', 'أوقفها للأشياء التي تبيعها فقط ولا تشتريها أبدًا. عند تشغيلها تنطبق الحقول أسفلها على مستندات الشراء.'],
                    ['الحساب (الشراء)', 'حساب المصروف أو التكلفة الذي يُرحّل إليه هذا الصنف عند شرائه. الافتراضي هو تكلفة البضاعة المباعة.'],
                    ['المورد المفضل', 'المورد الذي تشتري منه هذا الصنف عادة. هو تذكير على الصنف ويظهر في صفحة الصنف.'],
                    ['خدمة رقمية', 'تظهر للخدمات فقط. تصف الصنف بأنه يُسلّم إلكترونيًا، وهو أمر مهم لأسئلة مكان التوريد في المبيعات عبر الحدود.'],
                ],
                'pros' => [
                    'تُملأ المستندات في ثوانٍ لأن السعر والوصف يأتيان من الصنف.',
                    'الأسماء الموحدة تجعل التقارير حسب الصنف ذات معنى فعلي.',
                    'تصحيح واحد هنا يُحسّن كل مستند مستقبلي.',
                ],
                'cons' => [
                    'لا يوجد تتبع لكميات المخزون في ميزان حاليًا، فيجب حفظ عدّ المستودع خارج النظام.',
                    'تغيير السعر هنا لا يغيّر المستندات المنشأة سابقًا. تحتفظ بالسعر الذي حُفظت به.',
                    'كميات المخزون ما زالت لا تُتتبع، وضريبة الصنف مجرد افتراضي: يمكن للمستخدم تجاوزها في سطر المستند، لذا افحص فواتير حقيقية دوريًا.',
                ],
                'tip' => 'أنشئ الصنف تمامًا كما يجب أن يظهر على فاتورة العميل، ثم اصنع فاتورة تجريبية به واقرأ ملف PDF قبل استخدامه فعليًا.',
            ],
        ],

        'sales' => [
            'en' => [
                'title' => 'Sales invoices guide',
                'intro' => 'A sales invoice is the document your whole VAT return is built from. When an invoice is finalized, three things happen at once: the journal is posted (Dr Customer, Cr Sales, Cr Output VAT), the Fatoora invoice is created with its QR code and hash chain, and the customer balance opens. A finalized invoice cannot be edited or deleted; corrections are made only with a credit note.',
                'fields' => [
                    ['Customer', 'Who you are billing. If the customer has a VAT number, the invoice becomes a standard tax invoice. Without one it becomes a simplified invoice for a consumer. Check the contact before blaming the invoice.'],
                    ['Invoice number', 'Automatic, next in sequence. Gaps and manual numbers break the Fatoora hash chain logic, so let the system number your invoices.'],
                    ['Invoice date', 'Decides which VAT period the sale falls into. An invoice dated in December belongs to the December return even if the customer pays in February.'],
                    ['Due date', 'When payment is expected. It drives the aging on the dashboard and has no tax effect.'],
                    ['Invoice kind (ZATCA)', 'Auto means: standard if the customer has a VAT number, otherwise simplified. Standard invoices are cleared with ZATCA before issue in Phase 2; simplified invoices are reported within 24 hours.'],
                    ['Transaction type (ZATCA)', 'Describes the supply: standard supply, export, exempt supply and so on. This choice decides which box of the VAT return the sale lands in, so it is a tax decision, not decoration.'],
                    ['Item tax preference', 'Tax Exclusive means your line prices are before VAT and VAT is added on top. Tax Inclusive means your prices already contain VAT and the system splits it back out. Mixing the two up is the most common invoice mistake.'],
                    ['Line: Item and Description', 'Pick the item and its price and description fill in. The description prints on the customer invoice, so keep it professional.'],
                    ['Line: Qty and Rate', 'Quantity times rate is the line base. Everything else, discount and tax, is calculated from these two numbers.'],
                    ['Line: Disc %', 'Percentage discount on this line only. It reduces the taxable amount before VAT is calculated.'],
                    ['Line: Tax', 'The tax applied to this line: VAT 15%, zero rated or exempt. Different lines on one invoice may carry different taxes, and each line feeds its own return box.'],
                    ['Line: Amount', 'The line total including its VAT, calculated for you. If it surprises you, check the tax preference and the line tax before anything else.'],
                ],
                'pros' => [
                    'Totals, journals, Fatoora QR and the VAT return boxes all come from this one entry. Nothing is typed twice.',
                    'The customer balance and aging update themselves as payments arrive.',
                    'Emailing the invoice sends the customer a proper PDF from the same data.',
                ],
                'cons' => [
                    'A finalized invoice is locked forever. A wrong tax or wrong customer can only be fixed with a credit note and a new invoice.',
                    'The invoice date, not the payment date, decides the tax period. Backdating moves tax between periods and is visible in an audit.',
                    'Bad debt has no VAT relief in Saudi rules: if the customer never pays, the VAT on the sale is still due.',
                ],
                'tip' => 'Before finalizing, read the invoice once as if you were the customer and once as if you were the tax auditor. Both readings take ten seconds and catch almost everything.',
            ],
            'ar' => [
                'title' => 'دليل فواتير المبيعات',
                'intro' => 'فاتورة المبيعات هي المستند الذي يُبنى عليه إقرارك الضريبي كله. عند اعتماد الفاتورة تحدث ثلاثة أمور معًا: يُرحَّل القيد (مدين العميل، دائن المبيعات، دائن ضريبة المخرجات)، وتُنشأ فاتورة فاتورة الإلكترونية برمز QR وسلسلة البصمات، وينفتح رصيد العميل. الفاتورة المعتمدة لا تُعدَّل ولا تُحذف؛ التصحيح يكون فقط بإشعار دائن.',
                'fields' => [
                    ['العميل', 'من تُصدر له الفاتورة. إذا كان للعميل رقم ضريبي أصبحت الفاتورة ضريبية قياسية، وبدونه تصبح فاتورة مبسطة لمستهلك. تحقق من جهة الاتصال قبل لوم الفاتورة.'],
                    ['رقم الفاتورة', 'تلقائي، التالي في التسلسل. الفجوات والأرقام اليدوية تربك منطق سلسلة البصمات في فاتورة، فدع النظام يرقّم فواتيرك.'],
                    ['تاريخ الفاتورة', 'يحدد الفترة الضريبية التي تقع فيها البيعة. فاتورة ديسمبر تخص إقرار ديسمبر حتى لو دفع العميل في فبراير.'],
                    ['تاريخ الاستحقاق', 'متى يُتوقع الدفع. يحرّك أعمار الذمم في لوحة المعلومات وليس له أثر ضريبي.'],
                    ['نوع الفاتورة (زاتكا)', 'تلقائي يعني: قياسية إذا كان للعميل رقم ضريبي وإلا مبسطة. الفواتير القياسية تُخليَّص لدى زاتكا قبل الإصدار في المرحلة الثانية، والمبسطة تُبلَّغ خلال 24 ساعة.'],
                    ['نوع المعاملة (زاتكا)', 'يصف التوريد: توريد قياسي، تصدير، توريد معفى وهكذا. هذا الاختيار يقرر في أي خانة من الإقرار تقع البيعة، فهو قرار ضريبي لا زخرفة.'],
                    ['تفضيل ضريبة الصنف', 'غير شامل الضريبة يعني أن أسعار السطور قبل الضريبة وتُضاف الضريبة فوقها. شامل الضريبة يعني أن أسعارك تتضمن الضريبة أصلًا والنظام يفصلها. الخلط بينهما هو خطأ الفواتير الأشهر.'],
                    ['السطر: الصنف والوصف', 'اختر الصنف فيُملأ سعره ووصفه. الوصف يُطبع على فاتورة العميل فاجعله مهنيًا.'],
                    ['السطر: الكمية والسعر', 'الكمية ضرب السعر هو أساس السطر. كل ما عداه، الخصم والضريبة، يُحسب من هذين الرقمين.'],
                    ['السطر: نسبة الخصم', 'خصم بالنسبة على هذا السطر فقط. يخفّض المبلغ الخاضع للضريبة قبل حسابها.'],
                    ['السطر: الضريبة', 'الضريبة المطبقة على هذا السطر: 15% أو صفرية أو معفاة. قد تحمل سطور الفاتورة الواحدة ضرائب مختلفة، وكل سطر يغذي خانته في الإقرار.'],
                    ['السطر: المبلغ', 'إجمالي السطر شاملًا ضريبته، محسوب لك. إذا فاجأك فراجع تفضيل الضريبة وضريبة السطر قبل أي شيء آخر.'],
                ],
                'pros' => [
                    'الإجماليات والقيود ورمز فاتورة وخانات الإقرار كلها تأتي من إدخال واحد. لا شيء يُكتب مرتين.',
                    'رصيد العميل وأعماره تتحدث تلقائيًا مع وصول الدفعات.',
                    'إرسال الفاتورة بالبريد يبعث للعميل ملف PDF سليمًا من نفس البيانات.',
                ],
                'cons' => [
                    'الفاتورة المعتمدة مقفلة للأبد. الضريبة الخاطئة أو العميل الخاطئ لا يُصلحان إلا بإشعار دائن وفاتورة جديدة.',
                    'تاريخ الفاتورة لا تاريخ الدفع هو ما يقرر الفترة الضريبية. التأريخ الرجعي ينقل الضريبة بين الفترات ويظهر في التدقيق.',
                    'لا توجد رحمة ضريبية للديون المعدومة في القواعد السعودية: إذا لم يدفع العميل أبدًا فالضريبة على البيعة مستحقة رغم ذلك.',
                ],
                'tip' => 'قبل الاعتماد، اقرأ الفاتورة مرة كأنك العميل ومرة كأنك مدقق الضرائب. القراءتان تأخذان عشر ثوانٍ وتصيدان كل شيء تقريبًا.',
            ],
        ],

        'quotes' => [
            'en' => [
                'title' => 'Quotes guide',
                'intro' => 'A quote is a price promise, not a sale. It posts nothing to the ledger and nothing to the VAT return. When the customer agrees, one click converts it into a draft invoice, and only then does accounting begin.',
                'fields' => [
                    ['Customer', 'Who the price is offered to. The same customer record is carried into the invoice when the quote is converted.'],
                    ['Quote number', 'Automatic, next in sequence. Quotes have their own sequence, separate from invoices.'],
                    ['Quote date', 'The day the offer is made. It has no tax effect because a quote is not a supply.'],
                    ['Expiry date', 'The last day the price is promised until. After this date, send a fresh quote instead of converting an old one with old prices.'],
                    ['Reference', 'Optional: the customer PO or enquiry number, so the customer can match your quote to their paperwork.'],
                    ['Item tax preference and lines', 'Exactly like an invoice: exclusive adds VAT on top, inclusive splits it out, and each line carries its own tax. The converted invoice inherits these choices, so set them as carefully as on an invoice.'],
                ],
                'pros' => [
                    'Prices are agreed in writing before any tax document exists.',
                    'Conversion to invoice takes one click and copies every line.',
                    'Quotes never pollute the ledger or the return while you are still negotiating.',
                ],
                'cons' => [
                    'A quote is not revenue and not a tax invoice. Never let a customer treat it as one.',
                    'An old quote converted months later carries old prices and old tax choices into a live invoice.',
                ],
                'tip' => 'Always set an expiry date. A quote without one is a promise your future self has to argue about.',
            ],
            'ar' => [
                'title' => 'دليل عروض الأسعار',
                'intro' => 'عرض السعر وعد بالسعر، وليس بيعًا. لا يرحّل شيئًا إلى الدفتر ولا إلى الإقرار الضريبي. عندما يوافق العميل، نقرة واحدة تحوّله إلى مسودة فاتورة، وعندها فقط تبدأ المحاسبة.',
                'fields' => [
                    ['العميل', 'من يُقدَّم له السعر. يُنقل نفس سجل العميل إلى الفاتورة عند تحويل العرض.'],
                    ['رقم العرض', 'تلقائي، التالي في التسلسل. لعروض الأسعار تسلسلها الخاص، منفصل عن الفواتير.'],
                    ['تاريخ العرض', 'يوم تقديم العرض. ليس له أثر ضريبي لأن العرض ليس توريدًا.'],
                    ['تاريخ الانتهاء', 'آخر يوم يُوعد فيه بهذا السعر. بعد هذا التاريخ أرسل عرضًا جديدًا بدل تحويل قديم بأسعار قديمة.'],
                    ['المرجع', 'اختياري: رقم طلب الشراء أو الاستفسار لدى العميل، ليربط العميل عرضك بأوراقه.'],
                    ['تفضيل الضريبة والسطور', 'تمامًا كالفاتورة: غير الشامل يضيف الضريبة فوق السعر، والشامل يفصلها، وكل سطر يحمل ضريبته. الفاتورة المحوَّلة ترث هذه الخيارات، فاضبطها بعناية الفاتورة نفسها.'],
                ],
                'pros' => [
                    'الأسعار تُتفق كتابة قبل وجود أي مستند ضريبي.',
                    'التحويل إلى فاتورة بنقرة واحدة وينسخ كل السطور.',
                    'العروض لا تلوث الدفتر ولا الإقرار أثناء التفاوض.',
                ],
                'cons' => [
                    'العرض ليس إيرادًا وليس فاتورة ضريبية. لا تدع عميلًا يعامله كذلك أبدًا.',
                    'عرض قديم يُحوَّل بعد أشهر يحمل أسعارًا وخيارات ضريبية قديمة إلى فاتورة حية.',
                ],
                'tip' => 'ضع دائمًا تاريخ انتهاء. العرض بلا انتهاء وعد سيجادل عنه نفسك في المستقبل.',
            ],
        ],

        'challans' => [
            'en' => [
                'title' => 'Delivery challans guide',
                'intro' => 'A delivery challan is the paperwork that travels with the goods. It proves what left your store and what the customer received. It is not an invoice: it posts no journal and carries no VAT. When the delivery is billed, convert it to an invoice.',
                'fields' => [
                    ['Customer', 'Who receives the goods. Their driver or store signs against this name.'],
                    ['Challan number', 'Automatic, next in its own sequence, so a challan can never be confused with an invoice number.'],
                    ['Challan date', 'The day the goods move. If goods and invoice travel on different days, this date is your delivery evidence.'],
                    ['Reference', 'Optional: the order or trip number, useful when one vehicle carries several deliveries.'],
                    ['Lines', 'Items and quantities actually loaded. Quantities matter more than prices here: the challan is a counting document.'],
                ],
                'pros' => [
                    'Delivery disputes end quickly when quantities were signed for at the gate.',
                    'Billing later is one click: the challan converts to an invoice with the same lines.',
                    'Goods can move today while invoicing follows the customer agreed cycle.',
                ],
                'cons' => [
                    'A challan never replaces a tax invoice. Goods delivered and never invoiced are untaxed sales waiting to be found.',
                    'If the delivered quantity differs from the challan, correct the challan before converting it, not the invoice after.',
                ],
                'tip' => 'Convert challans to invoices on a fixed weekly rhythm. A drawer full of unconverted challans is unbilled revenue and a tax risk at the same time.',
            ],
            'ar' => [
                'title' => 'دليل سندات التسليم',
                'intro' => 'سند التسليم هو الورقة التي ترافق البضاعة. يثبت ما غادر متجرك وما استلمه العميل. هو ليس فاتورة: لا يرحّل قيدًا ولا يحمل ضريبة. عند فوترة التسليم، حوّله إلى فاتورة.',
                'fields' => [
                    ['العميل', 'من يستلم البضاعة. سائقه أو متجره يوقّع مقابل هذا الاسم.'],
                    ['رقم السند', 'تلقائي، التالي في تسلسله الخاص، فلا يلتبس سند أبدًا برقم فاتورة.'],
                    ['تاريخ السند', 'يوم تحرك البضاعة. إذا سافرت البضاعة والفاتورة في يومين مختلفين فهذا التاريخ هو دليل التسليم.'],
                    ['المرجع', 'اختياري: رقم الطلب أو الرحلة، مفيد عندما تحمل مركبة واحدة عدة تسليمات.'],
                    ['السطور', 'الأصناف والكميات المحمّلة فعليًا. الكميات أهم من الأسعار هنا: السند مستند عدّ.'],
                ],
                'pros' => [
                    'نزاعات التسليم تنتهي بسرعة عندما تكون الكميات موقعة عند البوابة.',
                    'الفوترة لاحقًا بنقرة واحدة: يتحول السند إلى فاتورة بنفس السطور.',
                    'تتحرك البضاعة اليوم بينما تتبع الفوترة دورة العميل المتفق عليها.',
                ],
                'cons' => [
                    'السند لا يحل محل الفاتورة الضريبية أبدًا. بضاعة سلّمت ولم تُفوتر مبيعات غير مضروبة تنتظر من يكتشفها.',
                    'إذا اختلفت الكمية المسلّمة عن السند، صحّح السند قبل تحويله لا الفاتورة بعده.',
                ],
                'tip' => 'حوّل السندات إلى فواتير بإيقاع أسبوعي ثابت. درج مليء بسندات غير محوّلة هو إيراد غير مفوتر وخطر ضريبي في آن واحد.',
            ],
        ],

        'payments-received' => [
            'en' => [
                'title' => 'Payments received guide',
                'intro' => 'This is where customer money is matched to invoices. Recording a payment closes the loop opened by the invoice: the customer balance falls, the status moves to Paid or Partially Paid, the journal posts (Dr Bank or Cash, Cr Customer), and the customer is emailed a payment confirmation when email is on.',
                'fields' => [
                    ['Customer name', 'The customer the money came from. Picking the customer loads every unpaid invoice they have, ready to allocate against.'],
                    ['Amount received (SAR)', 'What actually arrived, before any allocation. It may be more than one invoice: type how much of it settles each invoice in the table below the form.'],
                    ['Bank charges', 'What the bank kept out of the transfer. The customer is credited with the full amount, the charges post to the Bank Charges expense account, and only the net lands in your bank.'],
                    ['Unpaid invoices table', 'One row per open invoice with its amount and balance due. Fill the Payment column per invoice; each invoice is capped at its own balance due.'],
                    ['Amount in excess', 'Whatever is left after allocation stays on the customer as unused credit. It is shown on the payments list and on the customer page, and can be applied to a future invoice from that invoice page without money moving again.'],
                    ['Date', 'The day the money arrived. Bank matching later compares this date with the statement.'],
                    ['Payment mode', 'Cash, bank transfer, card and so on. A reporting label that should match how the money really moved.'],
                    ['Account (deposit to)', 'Which of your bank or cash accounts received the money. Choosing it makes the banking module agree with this payment automatically. Choosing No account keeps the payment out of the bank books.'],
                    ['Reference (optional)', 'The transfer or cheque number. This is what you search for when the customer says they paid and you cannot find it.'],
                    ['Notes (optional)', 'Anything unusual about this payment: a deduction the customer took, a promise for the rest, and so on.'],
                ],
                'pros' => [
                    'Customer balances and aging are always current, so credit decisions are safe.',
                    'Payments tied to accounts reconcile themselves in Banking.',
                    'The customer gets a confirmation email without anyone writing it.',
                ],
                'cons' => [
                    'A payment recorded against the wrong invoice leaves one invoice falsely open and another falsely closed.',
                    'VAT is not touched by payments. Tax was settled by the invoice; do not expect paying or receiving money to change the return.',
                ],
                'tip' => 'Record payments the day the money lands, with the transfer reference. A week of unrecorded payments makes the aging report useless exactly when you need it.',
            ],
            'ar' => [
                'title' => 'دليل المدفوعات المستلمة',
                'intro' => 'هنا تُربط أموال العملاء بالفواتير. تسجيل الدفعة يغلق الحلقة التي فتحتها الفاتورة: ينخفض رصيد العميل، وتتحرك الحالة إلى مدفوعة أو مدفوعة جزئيًا، ويُرحَّل القيد (مدين البنك أو الصندوق، دائن العميل)، ويُرسل للعميل تأكيد بالدفع عبر البريد عندما تكون الخدمة مفعّلة.',
                'fields' => [
                    ['اسم العميل', 'العميل الذي جاء منه المال. اختيار العميل يحمّل كل فواتيره غير المدفوعة جاهزة للتوزيع عليها.'],
                    ['المبلغ المستلم (ريال)', 'ما وصل فعليًا قبل أي توزيع. قد يغطي أكثر من فاتورة: اكتب كم يسوّي من كل فاتورة في الجدول أسفل النموذج.'],
                    ['الرسوم البنكية', 'ما اقتطعه البنك من التحويل. يُحتسب للعميل المبلغ الكامل، وتُرحّل الرسوم إلى حساب رسوم البنك، ولا يصل إلى بنكك إلا الصافي.'],
                    ['جدول الفواتير غير المدفوعة', 'سطر لكل فاتورة مفتوحة مع مبلغها ورصيدها المستحق. املأ عمود الدفع لكل فاتورة؛ كل فاتورة محدودة برصيدها المستحق.'],
                    ['المبلغ الزائد', 'ما يتبقى بعد التوزيع يبقى للعميل كرصيد غير مستخدم. يظهر في قائمة المدفوعات وفي صفحة العميل، ويمكن تطبيقه على فاتورة مستقبلية من صفحة تلك الفاتورة دون حركة مال جديدة.'],
                    ['التاريخ', 'يوم وصول المال. المطابقة البنكية لاحقًا تقارن هذا التاريخ بالكشف.'],
                    ['طريقة الدفع', 'نقدًا، تحويل بنكي، بطاقة وهكذا. وسم للتقارير يجب أن يطابق حركة المال الفعلية.'],
                    ['الحساب (يُودع في)', 'أي حساباتك البنكية أو النقدية استلم المال. اختياره يجعل وحدة البنوك تتفق مع هذه الدفعة تلقائيًا. اختيار «لا حساب» يبقي الدفعة خارج دفاتر البنك.'],
                    ['المرجع (اختياري)', 'رقم التحويل أو الشيك. هو ما تبحث عنه عندما يقول العميل إنه دفع ولا تجده.'],
                    ['ملاحظات (اختياري)', 'أي شيء غير معتاد في هذه الدفعة: خصم أخذه العميل، وعد بالباقي، وهكذا.'],
                ],
                'pros' => [
                    'أرصدة العملاء وأعمارها محدثة دائمًا، فقرارات الائتمان آمنة.',
                    'الدفعات المرتبطة بالحسابات تُسوّي نفسها في وحدة البنوك.',
                    'يصل العميل تأكيد بالبريد دون أن يكتبه أحد.',
                ],
                'cons' => [
                    'دفعة تُسجَّل مقابل فاتورة خاطئة تترك فاتورة مفتوحة زورًا وأخرى مغلقة زورًا.',
                    'الضريبة لا تمسّها الدفعات. الضريبة سوّتها الفاتورة؛ لا تتوقع أن يغيّر الدفع أو القبض الإقرار.',
                ],
                'tip' => 'سجّل الدفعات يوم وصول المال، مع مرجع التحويل. أسبوع من الدفعات غير المسجلة يجعل تقرير الأعمار عديم الفائدة وقت حاجتك إليه بالضبط.',
            ],
        ],

        'payments-made' => [
            'en' => [
                'title' => 'Payments made guide',
                'intro' => 'This is the mirror of payments received: money leaving you, matched to supplier bills. Recording a payment reduces what you owe, posts the journal (Dr Supplier, Cr Bank or Cash), and gives the banking module a payment to reconcile against the statement.',
                'fields' => [
                    ['Vendor name', 'The vendor being paid. Picking the vendor loads every unpaid bill they have, ready to allocate against.'],
                    ['Payment made (SAR)', 'What actually left your account, before any allocation. Type how much of it settles each bill in the table below the form; each bill is capped at its own balance due.'],
                    ['Amount in excess', 'Whatever is left after allocation stays with the vendor as unused credit, shown on the payments list, and can be applied to a future bill from that bill page.'],
                    ['Date', 'The day the money left. Suppliers judge your reliability by this date, and bank matching uses it too.'],
                    ['Payment mode', 'How you paid: transfer, cash, card. Keep it truthful; it is your first evidence in a dispute.'],
                    ['Account (paid through)', 'Which bank or cash account the money left from. This is what makes the bank balance in Mizan move.'],
                    ['Reference (optional)', 'Your transfer number. Quote it when the supplier claims they were not paid.'],
                    ['Notes (optional)', 'Reason for a short payment, an agreed deduction, or anything the next person needs to know.'],
                ],
                'pros' => [
                    'Supplier balances stay exact, so you never pay a bill twice.',
                    'Cash planning becomes real: payables and their dates are visible in one place.',
                    'Every payment has a document, a date and a reference when a supplier asks.',
                ],
                'cons' => [
                    'Paying a bill does not change input VAT. The VAT was claimed by the bill itself, paid or not.',
                    'Recording the payment before the money actually leaves makes the bank balance in Mizan fiction.',
                ],
                'tip' => 'Pay from the bill screen so the document is chosen for you, and paste the bank transfer reference in before you close the form.',
            ],
            'ar' => [
                'title' => 'دليل المدفوعات الصادرة',
                'intro' => 'هذا هو مرآة المدفوعات المستلمة: مال يغادرك، مربوط بفواتير الموردين. تسجيل الدفعة يخفّض ما عليك، ويرحّل القيد (مدين المورد، دائن البنك أو الصندوق)، ويمنح وحدة البنوك دفعة لتسويتها مع الكشف.',
                'fields' => [
                    ['اسم المورد', 'المورد الذي يُدفع له. اختيار المورد يحمّل كل سندات مشترياته غير المدفوعة جاهزة للتوزيع عليها.'],
                    ['المبلغ المدفوع (ريال)', 'ما غادر حسابك فعليًا قبل أي توزيع. اكتب كم يسوّي من كل سند في الجدول أسفل النموذج؛ كل سند محدود برصيده المستحق، والدفعات الجزئية مسموحة.'],
                    ['المبلغ الزائد', 'ما يتبقى بعد التوزيع يبقى لدى المورد كرصيد غير مستخدم، يظهر في قائمة المدفوعات، ويمكن تطبيقه على سند مستقبلي من صفحة ذلك السند.'],
                    ['التاريخ', 'يوم مغادرة المال. الموردون يحكمون على موثوقيتك من هذا التاريخ، والمطابقة البنكية تستخدمه أيضًا.'],
                    ['طريقة الدفع', 'كيف دفعت: تحويل، نقدًا، بطاقة. اجعلها صادقة؛ فهي دليلك الأول في أي نزاع.'],
                    ['الحساب (دُفع عبر)', 'من أي حساب بنكي أو نقدي خرج المال. هذا ما يحرّك رصيد البنك في ميزان.'],
                    ['المرجع (اختياري)', 'رقم تحويلك. اذكره عندما يدّعي المورد أنه لم يُدفع له.'],
                    ['ملاحظات (اختياري)', 'سبب الدفع الناقص، خصم متفق عليه، أو أي شيء يحتاج من يأتي بعدك معرفته.'],
                ],
                'pros' => [
                    'أرصدة الموردين تبقى دقيقة، فلا تدفع فاتورة مرتين أبدًا.',
                    'تخطيط النقد يصبح حقيقيًا: المستحقات وتواريخها ظاهرة في مكان واحد.',
                    'كل دفعة لها مستند وتاريخ ومرجع عندما يسأل المورد.',
                ],
                'cons' => [
                    'دفع الفاتورة لا يغيّر ضريبة المدخلات. الضريبة طالبت بها الفاتورة نفسها، دُفعت أم لم تُدفع.',
                    'تسجيل الدفعة قبل خروج المال فعليًا يجعل رصيد البنك في ميزان خيالًا.',
                ],
                'tip' => 'ادفع من شاشة الفاتورة ليُختار المستند نيابة عنك، والصق مرجع التحويل البنكي قبل إغلاق النموذج.',
            ],
        ],

        'expenses' => [
            'en' => [
                'title' => 'Expenses guide',
                'intro' => 'Expenses are the everyday costs that do not arrive as supplier bills: rent, utilities, fuel, small purchases. Each expense carries its VAT treatment with it, and an expense only reaches the books and the return after its VAT check moves it to Posted. This module is where blocked VAT is caught, or missed.',
                'fields' => [
                    ['Paid to / Vendor', 'Pick the vendor when the cost came from a contact, so the expense also shows under that vendor. Otherwise type the supplier or shop name exactly as on the receipt; in an audit this name is matched against the paper.'],
                    ['Date', 'The day the cost was paid or incurred. It places the expense, and its input VAT, in the right return period.'],
                    ['Expense account', 'The ledger account this cost posts to: utilities, rent, fuel and so on. It drives the journal and the expense reports.'],
                    ['Amount and Amount is', 'The amount you paid, and whether it already includes VAT (Tax Inclusive) or VAT must be added on top (Tax Exclusive). The system splits or adds the VAT using the tax you choose.'],
                    ['Itemize', 'Splits one payment into several lines, each with its own expense account, note and tax. Use it when one bank payment covers different kinds of cost.'],
                    ['Paid through', 'The bank or cash account the money left from. The banking page shows the expense on that account.'],
                    ['Customer name (billable)', 'Set this when the cost will be charged on to a customer. Billable expenses can be filtered in the list and picked up when you invoice that customer.'],
                    ['Tax', 'The VAT treatment of this cost. VAT 15% makes the VAT part claimable input VAT, unless the cost is a blocked one. Zero or exempt means there is no VAT to claim.'],
                    ['Receipt', 'Attach the receipt photo. The accountant verifies the VAT from this image during the VAT check, and it is your evidence later.'],
                ],
                'pros' => [
                    'Small costs stop leaking out of the books; every riyal of claimable input VAT is captured.',
                    'The VAT check step gives the accountant a controlled moment to block what must not be claimed.',
                    'Receipts live with the expense, not in a shoebox.',
                ],
                'cons' => [
                    'Entertainment, catering and hospitality VAT is blocked by law in most cases, and personal or non business costs carry no claim at all. Choosing VAT 15% on them creates a wrong claim that survives until an audit finds it.',
                    'An expense left unposted is invisible to the return. Forgotten drafts quietly understate your input VAT.',
                    'Mandatory employee medical insurance and workplace catering required by law are exceptions where the VAT can be claimed. Know the difference before blocking everything.',
                ],
                'tip' => 'Photograph the receipt at the till and enter the expense the same day. The VAT check at month end then takes minutes, not an evening of detective work.',
            ],
            'ar' => [
                'title' => 'دليل المصروفات',
                'intro' => 'المصروفات هي التكاليف اليومية التي لا تصل كفواتير موردين: الإيجار والمرافق والوقود والمشتريات الصغيرة. كل مصروف يحمل معالجته الضريبية معه، ولا يصل المصروف إلى الدفاتر والإقرار إلا بعد أن ينقله فحص الضريبة إلى «مُرحَّل». في هذه الوحدة تُصاد الضريبة المحظورة أو تفلت.',
                'fields' => [
                    ['دُفع إلى / المورد', 'اختر المورد عندما جاءت التكلفة من جهة اتصال، فيظهر المصروف أيضًا تحت ذلك المورد. وإلا اكتب اسم المورد أو المتجر تمامًا كما في الإيصال؛ في التدقيق يُطابَق هذا الاسم مع الورقة.'],
                    ['التاريخ', 'يوم دُفعت التكلفة أو استُحقت. يضع المصروف وضريبة مدخلاته في فترة الإقرار الصحيحة.'],
                    ['حساب المصروف', 'الحساب الذي يُرحّل إليه هذا المصروف: مرافق، إيجار، وقود وهكذا. يحرّك القيد وتقارير المصروفات.'],
                    ['المبلغ وطريقته', 'المبلغ الذي دفعته، وهل يشمل الضريبة أصلًا (شامل الضريبة) أم تُضاف فوقه (غير شامل). النظام يفصل الضريبة أو يضيفها باستخدام الضريبة التي تختارها.'],
                    ['التفصيل (Itemize)', 'يجزّئ دفعة واحدة إلى عدة أسطر، لكل منها حساب مصروف وملاحظة وضريبة. استخدمه عندما تغطي دفعة بنكية واحدة أنواعًا مختلفة من التكاليف.'],
                    ['دُفع من خلال', 'الحساب البنكي أو النقدي الذي غادره المال. صفحة البنوك تُظهر المصروف على ذلك الحساب.'],
                    ['اسم العميل (قابل للفوترة)', 'عيّنه عندما ستُحمّل التكلفة على عميل. المصروفات القابلة للفوترة يمكن تصفيتها في القائمة والتقاطها عند فوترة ذلك العميل.'],
                    ['الضريبة', 'المعالجة الضريبية لهذه التكلفة. ضريبة 15% تجعل جزء الضريبة قابلًا للاسترجاع كمدخلات، ما لم تكن التكلفة محظورة. الصفرية أو المعفاة تعني لا ضريبة تُسترجع.'],
                    ['الإيصال', 'أرفق صورة الإيصال. يتحقق المحاسب من الضريبة من هذه الصورة أثناء فحص الضريبة، وهي دليلك لاحقًا.'],
                ],
                'pros' => [
                    'التكاليف الصغيرة تتوقف عن التسرب من الدفاتر؛ كل ريال من ضريبة المدخلات القابلة يُلتقط.',
                    'خطوة فحص الضريبة تمنح المحاسب لحظة مضبوطة لحظر ما لا يجب استرجاعه.',
                    'الإيصالات تعيش مع المصروف لا في صندوق أحذية.',
                ],
                'cons' => [
                    'ضريبة الترفيه والضيافة والمطاعم محظورة قانونًا في أغلب الحالات، والتكاليف الشخصية أو غير التجارية لا استرجاع لها أصلًا. اختيار 15% عليها يخلق استرجاعًا خاطئًا يعيش حتى يجده التدقيق.',
                    'مصروف يُترك غير مرحّل غير مرئي للإقرار. المسودات المنسية تُنقص ضريبة مدخلاتك بهدوء.',
                    'التأمين الطبي الإلزامي للموظفين وضيافة مكان العمل التي يفرضها القانون استثناءات يمكن استرجاع ضريبتها. اعرف الفرق قبل حظر كل شيء.',
                ],
                'tip' => 'صوّر الإيصال عند الصندوق وأدخل المصروف في نفس اليوم. فحص الضريبة آخر الشهر حينها يأخذ دقائق لا أمسية من التحري.',
            ],
        ],

        'banking' => [
            'en' => [
                'title' => 'Banking guide',
                'intro' => 'Banking is where the books meet reality. Accounts hold an opening balance plus every counted line. Imported statement lines start uncategorized and uncounted: they change nothing until you categorize them or match them to an invoice, bill or payment. Reconciliation is the moment you prove the book balance and the bank balance are the same number.',
                'fields' => [
                    ['Account name', 'The name you recognize the account by, for example the bank and purpose. It appears in payment forms across the app.'],
                    ['Type', 'Bank, card or cash. Cash accounts are your physical drawer; treat them with the same discipline as the bank.'],
                    ['Last 4 digits (optional)', 'The account or card ending, so statements can be matched to the right account at a glance.'],
                    ['Opening balance (SAR)', 'What the account held on the day you started keeping books here. Every later balance is built on this number, so it must be exact.'],
                    ['Money (transaction form)', 'Whether a manual line is money in or money out. Getting this backwards is the classic banking error; the amount sign follows this choice.'],
                    ['Date (transaction form)', 'The value date on the statement, not the day you type it.'],
                    ['Description (transaction form)', 'What the line will say in the books. Copy the statement wording so future matching is easy.'],
                    ['Amount (SAR) (transaction form)', 'The line amount as a positive number; direction comes from the Money choice.'],
                    ['Category (transaction form)', 'What the line is: a customer receipt, a supplier payment, a fee, a transfer. Categorizing is what makes a line count.'],
                    ['Statement file (CSV) (import)', 'The statement exported from your bank. Import lands lines uncategorized; nothing is final until you work through them.'],
                    ['Statement date (reconcile)', 'The closing date of the statement you are checking against.'],
                    ['Statement ending balance (reconcile)', 'The balance printed on that statement. Reconciliation is done when the difference to the book balance is zero.'],
                ],
                'pros' => [
                    'Duplicate and missing entries surface immediately instead of at year end.',
                    'Matched lines mean the sales and purchase records and the bank all tell one story.',
                    'The account balance in Mizan becomes a number you can trust for decisions.',
                ],
                'cons' => [
                    'Imported lines that are never categorized are invisible money: the books quietly drift from the bank.',
                    'A wrong opening balance poisons every reconciliation after it, forever, until it is found.',
                    'Matching a line to the wrong document makes two records wrong at once.',
                ],
                'tip' => 'Import weekly and reconcile monthly. A difference found in the same month is a five minute fix; a difference found in December is a project.',
            ],
            'ar' => [
                'title' => 'دليل البنوك',
                'intro' => 'البنوك هي حيث تلتقي الدفاتر بالواقع. الحسابات تحمل رصيدًا افتتاحيًا زائد كل سطر محسوب. سطور الكشف المستوردة تبدأ غير مصنفة وغير محسوبة: لا تغيّر شيئًا حتى تصنفها أو تطابقها مع فاتورة أو سند أو دفعة. التسوية هي اللحظة التي تثبت فيها أن رصيد الدفاتر ورصيد البنك رقم واحد.',
                'fields' => [
                    ['اسم الحساب', 'الاسم الذي تعرف الحساب به، مثل البنك والغرض. يظهر في نماذج الدفع عبر التطبيق.'],
                    ['النوع', 'بنك أو بطاقة أو نقد. الحسابات النقدية هي درجك الفعلي؛ عاملها بنفس انضباط البنك.'],
                    ['آخر 4 أرقام (اختياري)', 'نهاية الحساب أو البطاقة، لتُطابَق الكشوف مع الحساب الصحيح بنظرة.'],
                    ['الرصيد الافتتاحي (ريال)', 'ما كان في الحساب يوم بدأت مسك الدفاتر هنا. كل رصيد لاحق يُبنى على هذا الرقم فيجب أن يكون دقيقًا.'],
                    ['المال (نموذج المعاملة)', 'هل السطر اليدوي مال داخل أم خارج. عكس هذا هو خطأ البنوك الكلاسيكي؛ إشارة المبلغ تتبع هذا الاختيار.'],
                    ['التاريخ (نموذج المعاملة)', 'تاريخ القيمة في الكشف لا يوم كتابتك له.'],
                    ['الوصف (نموذج المعاملة)', 'ما سيقوله السطر في الدفاتر. انسخ صياغة الكشف لتسهل المطابقة مستقبلًا.'],
                    ['المبلغ (ريال) (نموذج المعاملة)', 'مبلغ السطر رقمًا موجبًا؛ الاتجاه يأتي من اختيار المال.'],
                    ['الفئة (نموذج المعاملة)', 'ما هو السطر: قبض من عميل، دفع لمورد، رسوم، تحويل. التصنيف هو ما يجعل السطر يُحسب.'],
                    ['ملف الكشف CSV (الاستيراد)', 'الكشف المصدَّر من بنكك. الاستيراد يُنزل السطور غير مصنفة؛ لا شيء نهائي حتى تعمل عليها.'],
                    ['تاريخ الكشف (التسوية)', 'تاريخ إغلاق الكشف الذي تتحقق مقابله.'],
                    ['رصيد نهاية الكشف (التسوية)', 'الرصيد المطبوع على ذلك الكشف. التسوية تنتهي عندما يكون الفرق عن رصيد الدفاتر صفرًا.'],
                ],
                'pros' => [
                    'الإدخالات المكررة والمفقودة تظهر فورًا بدل نهاية السنة.',
                    'السطور المطابقة تعني أن سجلات البيع والشراء والبنك تروي قصة واحدة.',
                    'رصيد الحساب في ميزان يصبح رقمًا تثق به للقرارات.',
                ],
                'cons' => [
                    'سطور مستوردة لا تُصنف أبدًا هي مال غير مرئي: تنحرف الدفاتر عن البنك بهدوء.',
                    'رصيد افتتاحي خاطئ يسمم كل تسوية بعده إلى الأبد حتى يُكتشف.',
                    'مطابقة سطر مع مستند خاطئ تجعل سجلين خاطئين في آن واحد.',
                ],
                'tip' => 'استورد أسبوعيًا وسوِّ شهريًا. فرق يُوجد في نفس الشهر إصلاحه خمس دقائق؛ وفرق يُوجد في ديسمبر مشروع كامل.',
            ],
        ],

        'contacts' => [
            'en' => [
                'title' => 'Contacts guide',
                'intro' => 'Contacts are your customers and suppliers, and they quietly control your documents. A customer VAT number decides whether their invoices are standard or simplified. A supplier record is part of the evidence behind your input VAT claims. Ten seconds of care here saves corrections on dozens of documents.',
                'fields' => [
                    ['Company or person name', 'The legal name as it should print on invoices. For a business customer this name sits next to their VAT number on a standard invoice.'],
                    ['Type', 'Customer or supplier. It decides which pickers the contact appears in: sales documents or purchase documents.'],
                    ['VAT number', 'For customers: present means standard invoices, absent means simplified. For suppliers: this number on their invoices supports your input claim. Type it from their certificate, never from memory.'],
                    ['Email', 'Where invoices and payment confirmations are sent. A wrong email means the customer never sees the invoice you think you sent.'],
                    ['Phone', 'The contact number used when a document needs a human follow up.'],
                    ['City, District, Street, Building number, Postal code', 'The address that prints on documents and, for your own customers, completes the address block a standard tax invoice expects. The full structured address matters more than it looks.'],
                    ['Display name', 'The name printed on documents and shown in lists. The company name can stay the full legal name while the display name stays short.'],
                    ['Customer Type', 'Business or Individual, for customers. It describes who you are selling to and sits on the contact record next to the tax treatment.'],
                    ['Primary contact', 'The main person at this company: salutation, first and last name. More people can be added on the Contact Persons tab.'],
                    ['Tax treatment', 'VAT Registered or Non VAT Registered. Together with the VAT number it decides how this contact is treated on documents and in the return.'],
                    ['Place of Supply (customers) / Source of Supply (vendors)', 'The GCC state the supply is treated as made in or from. It drives which return box a sale or purchase belongs in when it is not a plain domestic one.'],
                    ['Buyer ID type and value', 'An extra identity for the buyer on standard invoices: national ID, TIN, Iqama, passport, commercial registration and others. Used when a buyer asks for it on their invoice.'],
                    ['Payment terms', 'When payment is expected: on receipt, end of month, or net days. It is the due period shown on the contact page and used as the default expectation.'],
                    ['Opening balance', 'What this contact already owed, or was owed, on the day you started with Mizan. It counts into their outstanding balance from day one.'],
                    ['Enable portal', 'Records that this contact may be given portal access to see their own documents.'],
                    ['Contact language', 'The language this contact prefers for documents and emails.'],
                    ['Billing and shipping addresses', 'Two separate addresses on the Address tab. Billing goes on the invoice; shipping is where goods go. Use Copy billing address when they are the same.'],
                    ['Contact persons', 'The people at this company, each with email and phones, on their own tab.'],
                    ['Custom fields', 'Your own extra fields for anything the standard form does not hold, such as a trade licence number.'],
                    ['Reporting tags', 'Labels you attach to group this contact in reports.'],
                    ['Remarks', 'Short internal notes about this contact, up to 500 characters. They never print on documents.'],
                ],
                'pros' => [
                    'Documents pick the right kind automatically because the contact data is right.',
                    'Emailing and follow up stop depending on personal phone books.',
                    'One correction to a VAT number fixes every future document for that contact.',
                ],
                'cons' => [
                    'A customer VAT number typed wrong produces the wrong invoice kind and a wrong return box, repeatedly, until someone notices.',
                    'Changing a contact does not rewrite old documents. They keep what they were issued with, as the law expects.',
                    'Duplicate contacts for the same business split its balance across two records and make aging meaningless.',
                ],
                'tip' => 'Before saving a business contact, read the VAT number back digit by digit against their registration certificate. It is the cheapest audit you will ever pass.',
            ],
            'ar' => [
                'title' => 'دليل جهات الاتصال',
                'intro' => 'جهات الاتصال هي عملاؤك وموردوك، ويتحكمون بهدوء في مستنداتك. الرقم الضريبي للعميل يقرر إن كانت فواتيره قياسية أم مبسطة. وسجل المورد جزء من الدليل خلف مطالبات ضريبة مدخلاتك. عشر ثوانٍ من العناية هنا توفر تصحيحات على عشرات المستندات.',
                'fields' => [
                    ['اسم الشركة أو الشخص', 'الاسم القانوني كما يجب أن يُطبع على الفواتير. للعميل التجاري يجلس هذا الاسم بجانب رقمه الضريبي على الفاتورة القياسية.'],
                    ['النوع', 'عميل أو مورد. يقرر في أي قوائم اختيار تظهر جهة الاتصال: مستندات البيع أو مستندات الشراء.'],
                    ['الرقم الضريبي', 'للعملاء: وجوده يعني فواتير قياسية وغيابه يعني مبسطة. للموردين: هذا الرقم على فواتيرهم يدعم مطالبة مدخلاتك. اكتبه من شهادتهم لا من الذاكرة أبدًا.'],
                    ['البريد الإلكتروني', 'حيث تُرسل الفواتير وتأكيدات الدفع. بريد خاطئ يعني أن العميل لا يرى أبدًا الفاتورة التي تظن أنك أرسلتها.'],
                    ['الهاتف', 'رقم الاتصال المستخدم عندما يحتاج مستند متابعة بشرية.'],
                    ['المدينة، الحي، الشارع، رقم المبنى، الرمز البريدي', 'العنوان الذي يُطبع على المستندات، ولعملائك يكمل كتلة العنوان التي تتوقعها الفاتورة الضريبية القياسية. العنوان المنظم الكامل أهم مما يبدو.'],
                    ['اسم العرض', 'الاسم الذي يُطبع على المستندات ويظهر في القوائم. يمكن أن يبقى اسم الشركة هو الاسم القانوني الكامل بينما يبقى اسم العرض قصيرًا.'],
                    ['نوع العميل', 'شركة أو فرد، للعملاء. يصف من تبيع له ويجلس في سجل جهة الاتصال بجانب المعاملة الضريبية.'],
                    ['جهة الاتصال الأساسية', 'الشخص الرئيسي في هذه الشركة: اللقب والاسم الأول والأخير. يمكن إضافة المزيد في تبويب أشخاص الاتصال.'],
                    ['المعاملة الضريبية', 'مسجل في ضريبة القيمة المضافة أو غير مسجل. مع الرقم الضريبي تقرر كيف تُعامل جهة الاتصال في المستندات والإقرار.'],
                    ['مكان التوريد (للعملاء) / مصدر التوريد (للموردين)', 'دولة الخليج التي يُعامل التوريد على أنه تم فيها أو منها. توجه خانة الإقرار التي تنتمي إليها عملية البيع أو الشراء عندما لا تكون محلية بحتة.'],
                    ['نوع هوية المشتري وقيمتها', 'هوية إضافية للمشتري على الفواتير القياسية: الهوية الوطنية، الرقم الضريبي، الإقامة، الجواز، السجل التجاري وغيرها. تُستخدم عندما يطلبها المشتري على فاتورته.'],
                    ['شروط الدفع', 'متى يُتوقع الدفع: عند الاستلام، نهاية الشهر، أو أيام صافية. هي فترة الاستحقاق الظاهرة في صفحة جهة الاتصال.'],
                    ['الرصيد الافتتاحي', 'ما كانت جهة الاتصال مدينة به أو دائنة به يوم بدأت مع ميزان. يُحسب في رصيدها المستحق من اليوم الأول.'],
                    ['تفعيل البوابة', 'يسجل أن هذه الجهة يمكن منحها وصول البوابة لرؤية مستنداتها الخاصة.'],
                    ['لغة جهة الاتصال', 'اللغة التي تفضلها جهة الاتصال للمستندات والرسائل.'],
                    ['عنوانا الفوترة والشحن', 'عنوانان منفصلان في تبويب العنوان. الفوترة تذهب على الفاتورة؛ والشحن هو وجهة البضاعة. استخدم نسخ عنوان الفوترة عندما يكونان متماثلين.'],
                    ['أشخاص الاتصال', 'الأشخاص في هذه الشركة، لكل منهم بريد وهواتف، في تبويب خاص.'],
                    ['الحقول المخصصة', 'حقولك الإضافية لأي شيء لا يحمله النموذج القياسي، مثل رقم رخصة تجارية.'],
                    ['وسوم التقارير', 'تصنيفات تلحقها لتجميع جهة الاتصال في التقارير.'],
                    ['الملاحظات', 'ملاحظات داخلية قصيرة عن جهة الاتصال، حتى ٥٠٠ حرف. لا تُطبع على المستندات أبدًا.'],
                ],
                'pros' => [
                    'المستندات تختار النوع الصحيح تلقائيًا لأن بيانات جهة الاتصال صحيحة.',
                    'الإرسال والمتابعة يتوقفان عن الاعتماد على دفاتر الهواتف الشخصية.',
                    'تصحيح واحد للرقم الضريبي يصلح كل مستند مستقبلي لتلك الجهة.',
                ],
                'cons' => [
                    'رقم ضريبي لعميل يُكتب خطأ ينتج نوع فاتورة خاطئًا وخانة إقرار خاطئة، مرارًا، حتى ينتبه أحد.',
                    'تغيير جهة اتصال لا يعيد كتابة المستندات القديمة. تحتفظ بما صدرت به كما يتوقع القانون.',
                    'جهات مكررة لنفس العمل تجزّئ رصيده على سجلين وتجعل الأعمار بلا معنى.',
                ],
                'tip' => 'قبل حفظ جهة اتصال تجارية، اقرأ الرقم الضريبي رقمًا رقمًا مقابل شهادة تسجيلهم. هو أرخص تدقيق ستنجح فيه أبدًا.',
            ],
        ],

        'credit-notes' => [
            'en' => [
                'title' => 'Credit notes guide',
                'intro' => 'A credit note is the only legal way to reduce a finalized invoice: goods returned, a price corrected, a service cancelled. It reverses the same return box and the same output VAT as the original sale, and it applies against the invoice balance. Deleting or editing the invoice instead is exactly what the e-invoicing rules punish.',
                'fields' => [
                    ['Customer', 'The customer of the original sale. The note belongs to the same customer or the application against their invoices will not make sense.'],
                    ['Credit note number', 'Automatic, in its own sequence, and finalized into the Fatoora chain like an invoice.'],
                    ['Date', 'The date of the correction. It places the VAT reduction in the return period of the note, not of the original invoice.'],
                    ['Reason', 'Why the credit exists: goods or services refund, price correction and so on. Auditors read this field first.'],
                    ['Transaction type (ZATCA)', 'Must mirror the original sale. A credit against an export sale reduces the export box, not the standard box.'],
                    ['Apply to invoice (optional)', 'Link the note to the invoice it reduces. Applied credit lowers the invoice balance due; whatever is left stays as open credit for the customer.'],
                    ['Lines', 'What is being credited, with the same tax as the original lines. Crediting at a different tax rate than the sale is a classic return error.'],
                ],
                'pros' => [
                    'Corrections stay legal, traceable and inside the Fatoora chain.',
                    'The VAT return reduces itself in the right box and period.',
                    'Customer balances stay honest after returns.',
                ],
                'cons' => [
                    'A credit note cannot exceed reality: credit is applied only up to the invoice balance owed, the rest waits as open credit.',
                    'A note dated in a later period moves the VAT reduction to that period. Backdating it into the original period rewrites a filed story.',
                    'Credit without a real return or correction is how fake VAT reductions are made. The reason field is not a formality.',
                ],
                'tip' => 'Always apply the note to its invoice before closing the screen, and write the reason as if the auditor will read it, because they will.',
            ],
            'ar' => [
                'title' => 'دليل الإشعارات الدائنة',
                'intro' => 'الإشعار الدائن هو الطريقة القانونية الوحيدة لتخفيض فاتورة معتمدة: بضاعة مرتجعة، سعر مصحح، خدمة ملغاة. يعكس نفس خانة الإقرار ونفس ضريبة مخرجات البيعة الأصلية، ويُطبق مقابل رصيد الفاتورة. حذف الفاتورة أو تعديلها بدلًا من ذلك هو بالضبط ما تعاقب عليه قواعد الفوترة الإلكترونية.',
                'fields' => [
                    ['العميل', 'عميل البيعة الأصلية. ينتمي الإشعار لنفس العميل وإلا فلن يكون تطبيقه على فواتيره منطقيًا.'],
                    ['رقم الإشعار الدائن', 'تلقائي، في تسلسله الخاص، ويُعتمد في سلسلة فاتورة كالفاتورة.'],
                    ['التاريخ', 'تاريخ التصحيح. يضع تخفيض الضريبة في فترة إقرار الإشعار لا فترة الفاتورة الأصلية.'],
                    ['السبب', 'لماذا وُجد الإشعار: استرجاع بضاعة أو خدمات، تصحيح سعر وهكذا. المدققون يقرؤون هذا الحقل أولًا.'],
                    ['نوع المعاملة (زاتكا)', 'يجب أن يعكس البيعة الأصلية. إشعار مقابل بيعة تصدير يخفّض خانة التصدير لا الخانة القياسية.'],
                    ['التطبيق على فاتورة (اختياري)', 'اربط الإشعار بالفاتورة التي يخفّضها. التطبيق يخفّض رصيد الفاتورة المستحق؛ وما بقي يبقى رصيدًا مفتوحًا للعميل.'],
                    ['السطور', 'ما يُشعر به، بنفس ضريبة السطور الأصلية. الإشعار بمعدل ضريبة مختلف عن البيعة خطأ إقرار كلاسيكي.'],
                ],
                'pros' => [
                    'التصحيحات تبقى قانونية وقابلة للتتبع وداخل سلسلة فاتورة.',
                    'الإقرار الضريبي يخفّض نفسه في الخانة والفترة الصحيحتين.',
                    'أرصدة العملاء تبقى صادقة بعد المرتجعات.',
                ],
                'cons' => [
                    'الإشعار لا يمكن أن يتجاوز الواقع: يُطبق الرصيد فقط حتى رصيد الفاتورة المستحق، والباقي ينتظر كرصيد مفتوح.',
                    'إشعار بتاريخ في فترة لاحقة ينقل تخفيض الضريبة إلى تلك الفترة. تأريخه رجعيًا في الفترة الأصلية يعيد كتابة قصة مقدَّمة.',
                    'إشعار بلا مرتجع أو تصحيح حقيقي هو كيف تُصنع تخفيضات ضريبية وهمية. حقل السبب ليس شكليًا.',
                ],
                'tip' => 'طبّق الإشعار دائمًا على فاتورته قبل إغلاق الشاشة، واكتب السبب كأن المدقق سيقرؤه، لأنه سيفعل.',
            ],
        ],

        'vendor-credits' => [
            'en' => [
                'title' => 'Vendor credits guide',
                'intro' => 'A vendor credit is the purchase side mirror of a credit note: your supplier owes you a reduction, for returned goods or a price correction on their bill. It reduces what you owe the supplier and reverses the input VAT of the original purchase in the same return box.',
                'fields' => [
                    ['Vendor', 'The supplier who issued the credit. It must be the supplier of the original bill.'],
                    ['Vendor credit number', 'Automatic, in its own sequence in your books. Keep the supplier own credit note number in your records for matching.'],
                    ['Date', 'The date of the supplier credit note. It places the input VAT reversal in this period, whatever period the bill was in.'],
                    ['Reason', 'Why the credit exists. Match the supplier paperwork wording.'],
                    ['Apply to bill (optional)', 'Link the credit to the bill it reduces. Applied credit lowers the bill balance; any remainder stays as open credit with that supplier.'],
                    ['Lines', 'What is credited back, with the same tax treatment as the original bill lines.'],
                ],
                'pros' => [
                    'Supplier balances reflect returns immediately, so you never overpay after a return.',
                    'Input VAT reverses itself in the correct box instead of being hunted at return time.',
                    'Open credit with a supplier is visible instead of living in someone memory.',
                ],
                'cons' => [
                    'Entering a vendor credit the supplier never issued invents an input VAT reversal. Only record credits that exist on supplier paper.',
                    'Crediting at a different tax rate than the original bill quietly corrupts the purchase boxes.',
                ],
                'tip' => 'Record the vendor credit the day the supplier note arrives and apply it to the bill immediately, while the return is still on your desk.',
            ],
            'ar' => [
                'title' => 'دليل إشعارات الموردين',
                'intro' => 'إشعار المورد هو مرآة الإشعار الدائن في جهة الشراء: موردك مدين لك بتخفيض، لبضاعة مرتجعة أو تصحيح سعر في فاتورته. يخفّض ما عليك للمورد ويعكس ضريبة مدخلات الشراء الأصلي في نفس خانة الإقرار.',
                'fields' => [
                    ['المورد', 'المورد الذي أصدر الإشعار. يجب أن يكون مورد الفاتورة الأصلية.'],
                    ['رقم إشعار المورد', 'تلقائي، في تسلسله الخاص في دفاترك. احتفظ برقم إشعار المورد نفسه في سجلاتك للمطابقة.'],
                    ['التاريخ', 'تاريخ إشعار المورد. يضع عكس ضريبة المدخلات في هذه الفترة أيًا كانت فترة الفاتورة.'],
                    ['السبب', 'لماذا وُجد الإشعار. طابق صياغة أوراق المورد.'],
                    ['التطبيق على فاتورة (اختياري)', 'اربط الإشعار بالفاتورة التي يخفّضها. التطبيق يخفّض رصيد الفاتورة؛ وأي باقٍ يبقى رصيدًا مفتوحًا لدى ذلك المورد.'],
                    ['السطور', 'ما يُعاد إشعاره، بنفس المعالجة الضريبية لسطور الفاتورة الأصلية.'],
                ],
                'pros' => [
                    'أرصدة الموردين تعكس المرتجعات فورًا، فلا تدفع زائدًا بعد مرتجع أبدًا.',
                    'ضريبة المدخلات تعكس نفسها في الخانة الصحيحة بدل مطاردتها وقت الإقرار.',
                    'الرصيد المفتوح لدى مورد ظاهر بدل أن يعيش في ذاكرة أحدهم.',
                ],
                'cons' => [
                    'إدخال إشعار مورد لم يصدره المورد أبدًا يخترع عكسًا لضريبة مدخلات. سجّل فقط الإشعارات الموجودة على ورق المورد.',
                    'الإشعار بمعدل ضريبة مختلف عن الفاتورة الأصلية يفسد خانات المشتريات بهدوء.',
                ],
                'tip' => 'سجّل إشعار المورد يوم وصول ورقته وطبّقه على الفاتورة فورًا بينما المرتجع ما زال على مكتبك.',
            ],
        ],

        'recurring' => [
            'en' => [
                'title' => 'Recurring profiles guide',
                'intro' => 'A recurring profile is a template that gives birth to documents on a schedule: the monthly rent bill, the hosting retainer invoice, the standing expense. Mizan creates documents as drafts for invoices and bills, and posts recurring expenses, so a human still approves the money documents before they count.',
                'fields' => [
                    ['Recurring type', 'What this profile creates: a recurring invoice, bill or expense. The rest of the form changes to match the type.'],
                    ['Profile name', 'A name your team recognizes, for example Monthly hosting retainer. It is how you find the profile months later.'],
                    ['Customer / Vendor / Paid to', 'Who the generated document belongs to. For expenses this is the payee name and category instead.'],
                    ['Item tax preference and lines', 'Copied into every generated document. A wrong tax here repeats faithfully every period until someone fixes the profile.'],
                    ['Discount level and Transaction discount %', 'For recurring bills: the same discount logic as a normal bill, applied to every generated bill.'],
                    ['Amount (including VAT) and Tax', 'For recurring expenses: the fixed amount and its VAT treatment, posted each run.'],
                    ['Repeat every', 'The rhythm: how often a document is created, for example every 1 month.'],
                    ['Start date', 'The first run. Nothing is generated before this date.'],
                    ['End date (optional)', 'When the profile stops by itself. Leave empty for open ended arrangements.'],
                    ['Stop after this many runs (optional)', 'A hard count limit, useful for a fixed term contract of, say, 12 invoices.'],
                    ['Notes', 'Why this profile exists and anything the reviewer of each draft should check.'],
                ],
                'pros' => [
                    'Rent, subscriptions and retainers are never forgotten or entered late.',
                    'Every period gets an identical, correct document; only the review is human.',
                    'Drafts wait in the review queue instead of silently posting.',
                ],
                'cons' => [
                    'A profile keeps generating after the real arrangement ends unless someone stops it. Ended contracts are the classic source of ghost drafts.',
                    'A price or tax change in the real world does not update the profile by itself. The profile repeats the past perfectly.',
                    'Generated drafts that nobody reviews pile up and distort the review queue.',
                ],
                'tip' => 'When any recurring arrangement changes or ends, edit or stop the profile the same day, and glance at the profiles list once a month.',
            ],
            'ar' => [
                'title' => 'دليل الملفات المتكررة',
                'intro' => 'الملف المتكرر قالب يلد مستندات على جدول: فاتورة إيجار شهرية، فاتورة احتفاظ استضافة، مصروف ثابت. ميزان ينشئ المستندات كمسودات للفواتير والسندات، ويرحّل المصروفات المتكررة، فيبقى الإنسان موافقًا على مستندات المال قبل أن تُحسب.',
                'fields' => [
                    ['النوع المتكرر', 'ما ينشئه هذا الملف: فاتورة متكررة أو سند أو مصروف. بقية النموذج تتغير لتناسب النوع.'],
                    ['اسم الملف', 'اسم يعرفه فريقك، مثل احتفاظ استضافة شهري. هو كيف تجد الملف بعد أشهر.'],
                    ['العميل / المورد / دُفع إلى', 'لمن ينتمي المستند المنشأ. للمصروفات هذا اسم المستلم وفئته بدلًا من ذلك.'],
                    ['تفضيل الضريبة والسطور', 'يُنسخ إلى كل مستند منشأ. ضريبة خاطئة هنا تتكرر بإخلاص كل فترة حتى يصلح أحدهم الملف.'],
                    ['مستوى الخصم ونسبة خصم المعاملة', 'للسندات المتكررة: نفس منطق خصم السند العادي، يطبق على كل سند منشأ.'],
                    ['المبلغ (شامل الضريبة) والضريبة', 'للمصروفات المتكررة: المبلغ الثابت ومعالجته الضريبية، يُرحَّل كل تشغيل.'],
                    ['يُكرر كل', 'الإيقاع: كم مرة يُنشأ مستند، مثل كل شهر واحد.'],
                    ['تاريخ البدء', 'أول تشغيل. لا يُنشأ شيء قبل هذا التاريخ.'],
                    ['تاريخ الانتهاء (اختياري)', 'متى يتوقف الملف بنفسه. اتركه فارغًا للترتيبات المفتوحة.'],
                    ['التوقف بعد هذا العدد من التشغيلات (اختياري)', 'حد عددي صارم، مفيد لعقد محدد المدة مثل 12 فاتورة.'],
                    ['ملاحظات', 'لماذا وُجد هذا الملف وأي شيء يجب أن يفحصه مراجع كل مسودة.'],
                ],
                'pros' => [
                    'الإيجار والاشتراكات والاحتفاظات لا تُنسى أبدًا ولا تُدخل متأخرة.',
                    'كل فترة تحصل على مستند متطابق وصحيح؛ المراجعة فقط بشرية.',
                    'المسودات تنتظر في قائمة المراجعة بدل الترحيل الصامت.',
                ],
                'cons' => [
                    'الملف يستمر في التوليد بعد انتهاء الترتيب الحقيقي ما لم يوقفه أحد. العقود المنتهية هي مصدر المسودات الشبحية الكلاسيكي.',
                    'تغيّر السعر أو الضريبة في العالم الحقيقي لا يحدّث الملف بنفسه. الملف يكرر الماضي بإتقان.',
                    'مسودات منشأة لا يراجعها أحد تتراكم وتشوّه قائمة المراجعة.',
                ],
                'tip' => 'عندما يتغير أي ترتيب متكرر أو ينتهي، عدّل الملف أو أوقفه في نفس اليوم، وألقِ نظرة على قائمة الملفات مرة شهريًا.',
            ],
        ],

        'taxes' => [
            'en' => [
                'title' => 'Taxes guide',
                'intro' => 'Taxes are the rates your document lines choose from. The standard Saudi rate is VAT 15%. Zero rated and exempt are not the same thing: zero rated is a taxable sale at 0% that keeps input VAT claimable, exempt is outside VAT and blocks the input VAT of its costs. The type you set here decides how every line using this tax behaves in the return.',
                'fields' => [
                    ['Tax name', 'What the team sees in the line picker, for example VAT 15%. Name it so nobody has to guess.'],
                    ['Rate %', 'The percentage. 15 for standard VAT, 0 for both zero rated and exempt. The rate alone does not define the behaviour; the type does.'],
                    ['Type', 'Standard rated, zero rated or exempt. This is the field that decides the return box and whether related input VAT survives. Changing the type of a tax in use rewrites the meaning of future documents.'],
                    ['Status', 'Inactive taxes disappear from pickers on new documents. Old documents keep the tax they were saved with.'],
                    ['Make this the default tax', 'The tax pre selected on new document lines. For most Saudi businesses this is VAT 15%, so lines are right by default and exceptions are deliberate.'],
                ],
                'pros' => [
                    'One controlled list means every document in the company uses the same few treatments.',
                    'A correct default makes the common case effortless and the special cases conscious choices.',
                ],
                'cons' => [
                    'Creating a second 15% tax with a different type, or a 0% tax with the wrong type, splits the return boxes in ways nobody notices until filing.',
                    'Editing a tax does not change documents already saved. They keep their saved rate and type.',
                ],
                'tip' => 'Keep exactly three taxes for a normal Saudi company: VAT 15% standard, Zero rated, and Exempt. If a fourth appears, ask why before using it.',
            ],
            'ar' => [
                'title' => 'دليل الضرائب',
                'intro' => 'الضرائب هي المعدلات التي تختار منها سطور المستندات. المعدل السعودي القياسي هو ضريبة 15%. الصفرية والمعفاة ليستا شيئًا واحدًا: الصفرية بيع خاضع بمعدل صفر يبقي ضريبة المدخلات قابلة للاسترجاع، والمعفاة خارج الضريبة وتحظر ضريبة مدخلات تكاليفها. النوع الذي تضبطه هنا يقرر كيف يتصرف كل سطر يستخدم هذه الضريبة في الإقرار.',
                'fields' => [
                    ['اسم الضريبة', 'ما يراه الفريق في قائمة اختيار السطر، مثل ضريبة 15%. سمّها بحيث لا يخمّن أحد.'],
                    ['النسبة %', 'النسبة المئوية. 15 للضريبة القياسية، و0 لكل من الصفرية والمعفاة. النسبة وحدها لا تعرّف السلوك؛ النوع يعرّفه.'],
                    ['النوع', 'خاضعة قياسية أو صفرية أو معفاة. هذا هو الحقل الذي يقرر خانة الإقرار وبقاء ضريبة المدخلات المرتبطة. تغيير نوع ضريبة مستخدمة يعيد كتابة معنى المستندات المستقبلية.'],
                    ['الحالة', 'الضرائب غير النشطة تختفي من القوائم في المستندات الجديدة. المستندات القديمة تحتفظ بالضريبة التي حُفظت بها.'],
                    ['جعلها الضريبة الافتراضية', 'الضريبة المختارة مسبقًا في سطور المستندات الجديدة. لأغلب الأعمال السعودية هي 15%، فتكون السطور صحيحة افتراضيًا والاستثناءات قرارات واعية.'],
                ],
                'pros' => [
                    'قائمة واحدة مضبوطة تعني أن كل مستند في الشركة يستخدم نفس المعالجات القليلة.',
                    'افتراضي صحيح يجعل الحالة الشائعة بلا جهد والحالات الخاصة قرارات واعية.',
                ],
                'cons' => [
                    'إنشاء ضريبة 15% ثانية بنوع مختلف، أو ضريبة 0% بنوع خاطئ، يجزّئ خانات الإقرار بطرق لا يلاحظها أحد حتى التقديم.',
                    'تعديل ضريبة لا يغيّر المستندات المحفوظة أصلًا. تحتفظ بمعدلها ونوعها المحفوظين.',
                ],
                'tip' => 'احتفظ بثلاث ضرائب بالضبط لشركة سعودية عادية: 15% قياسية، وصفرية، ومعفاة. إذا ظهرت رابعة اسأل لماذا قبل استخدامها.',
            ],
        ],

        'accounting' => [
            'en' => [
                'title' => 'Accounting guide',
                'intro' => 'This is the double entry heart of Mizan. Every document you create elsewhere posts its journal here automatically through the Poster: invoices, bills, expenses, payments, credit notes and the VAT settlement. You read this module to verify the books, and you write in it only for the entries no document can make: owner capital, depreciation, corrections and year end adjustments.',
                'fields' => [
                    ['Chart of Accounts', 'The list of every account: assets, liabilities, capital, income and expenses. Documents post into these accounts; the chart is the map of where money can live.'],
                    ['Journal Entries', 'The dated register of every entry, each one balanced: total debit always equals total credit. Document entries appear here on their own; manual entries are added from this screen.'],
                    ['General Ledger', 'One account opened up: all its entries and its running balance. This is where you answer the question, why does this account hold this number.'],
                    ['Trial Balance', 'Every account balance on one page. Debit total must equal credit total. Equality proves the arithmetic, not that entries went to the right accounts.'],
                ],
                'pros' => [
                    'Because documents post themselves, the ledger is complete without a bookkeeper retyping anything.',
                    'Any number in any report can be traced back through the ledger to a journal and a document.',
                    'Unbalanced manual entries cannot be saved, so the oldest bookkeeping error is designed out.',
                ],
                'cons' => [
                    'Fixing a document journal directly is the wrong repair. Correct the document, or reverse with a proper entry, so the audit trail stays honest.',
                    'A tidy trial balance can still hide entries posted to the wrong account. Balance is necessary, not sufficient.',
                ],
                'tip' => 'When a number anywhere surprises you, walk it backwards: report, trial balance, ledger, journal, document. The mistake is always at one of those steps, and it is almost never the last one you check first.',
            ],
            'ar' => [
                'title' => 'دليل المحاسبة',
                'intro' => 'هذا هو قلب القيد المزدوج في ميزان. كل مستند تنشئه في مكان آخر يرحّل قيده هنا تلقائيًا عبر المرحّل: الفواتير والسندات والمصروفات والدفعات والإشعارات وتسوية الضريبة. تقرأ هذه الوحدة للتحقق من الدفاتر، ولا تكتب فيها إلا للقيود التي لا يصنعها مستند: رأس مال المالك، الإهلاك، التصحيحات وتسويات نهاية السنة.',
                'fields' => [
                    ['دليل الحسابات', 'قائمة كل حساب: أصول وخصوم ورأس مال وإيرادات ومصروفات. المستندات ترحّل إلى هذه الحسابات؛ الدليل هو خريطة أين يمكن أن يعيش المال.'],
                    ['قيود اليومية', 'السجل المؤرخ لكل قيد، كل واحد متوازن: إجمالي المدين يساوي دائمًا إجمالي الدائن. قيود المستندات تظهر هنا وحدها؛ والقيود اليدوية تُضاف من هذه الشاشة.'],
                    ['دفتر الأستاذ', 'حساب واحد مفتوح: كل قيوده ورصيده الجاري. هنا تجيب على سؤال: لماذا يحمل هذا الحساب هذا الرقم.'],
                    ['ميزان المراجعة', 'كل أرصدة الحسابات في صفحة واحدة. إجمالي المدين يجب أن يساوي إجمالي الدائن. المساواة تثبت الحساب لا أن القيود ذهبت للحسابات الصحيحة.'],
                ],
                'pros' => [
                    'لأن المستندات ترحّل نفسها، الدفتر مكتمل دون أن يعيد كاتب حسابات كتابة أي شيء.',
                    'أي رقم في أي تقرير يمكن تتبعه عبر الأستاذ إلى قيد ومستند.',
                    'القيود اليدوية غير المتوازنة لا يمكن حفظها، فأقدم خطأ محاسبي مصمم للخروج.',
                ],
                'cons' => [
                    'إصلاح قيد مستند مباشرة هو الإصلاح الخاطئ. صحّح المستند أو اعكس بقيد سليم، ليبقى أثر التدقيق صادقًا.',
                    'ميزان مراجعة مرتب قد يخفي قيودًا رُحّلت لحساب خاطئ. التوازن ضروري لا كافٍ.',
                ],
                'tip' => 'عندما يفاجئك رقم في أي مكان، امشِ به للخلف: التقرير، ميزان المراجعة، الأستاذ، اليومية، المستند. الخطأ دائمًا في إحدى هذه الخطوات، وتقريبًا لا يكون أبدًا آخر ما تتحقق منه أولًا.',
            ],
        ],

        'chart' => [
            'en' => [
                'title' => 'Chart of accounts guide',
                'intro' => 'The chart is the list of accounts every journal line lands in. Mizan starts a Saudi company with the accounts it needs: cash, bank, receivables, payables, stock, output VAT, input VAT, VAT payable, sales, purchases and the common expenses. Add accounts for your real needs; never rename an account into something it is not.',
                'fields' => [
                    ['Account name', 'The name the team will recognize in journals and reports. Clear beats clever: Office Rent, not Misc 4.'],
                    ['Type', 'Asset, liability, capital, income or expense. The type decides the normal balance of the account and where it appears in the balance sheet and profit and loss. A wrong type quietly bends both reports.'],
                    ['Detail (optional)', 'A short note about what belongs in this account. Future you, and any new accountant, will be grateful.'],
                ],
                'pros' => [
                    'A clean chart makes the trial balance and reports readable at a glance.',
                    'VAT accounts are separate and standard, so the return and the ledger can be reconciled.',
                ],
                'cons' => [
                    'Too many accounts is as bad as too few: twenty expense accounts nobody uses consistently is just noise.',
                    'Deactivating beats deleting. An account with history must stay readable forever.',
                ],
                'tip' => 'Before adding an account, search the chart for an existing one that already means the same thing. Most chart mess is duplicates with different names.',
            ],
            'ar' => [
                'title' => 'دليل دليل الحسابات',
                'intro' => 'الدليل هو قائمة الحسابات التي تهبط فيها كل سطور القيود. يبدأ ميزان الشركة السعودية بالحسابات التي تحتاجها: الصندوق والبنك والذمم المدينة والدائنة والمخزون وضريبة المخرجات وضريبة المدخلات والضريبة المستحقة والمبيعات والمشتريات والمصروفات الشائعة. أضف حسابات لحاجاتك الحقيقية؛ ولا تعيد تسمية حساب إلى ما ليس هو.',
                'fields' => [
                    ['اسم الحساب', 'الاسم الذي سيعرفه الفريق في القيود والتقارير. الوضوح يغلب الذكاء: إيجار المكتب لا متنوعات 4.'],
                    ['النوع', 'أصل أو خصم أو رأس مال أو إيراد أو مصروف. النوع يقرر الرصيد الطبيعي للحساب وأين يظهر في الميزانية وقائمة الدخل. نوع خاطئ يثني التقريرين بهدوء.'],
                    ['التفصيل (اختياري)', 'ملاحظة قصيرة حول ما ينتمي لهذا الحساب. نفسك في المستقبل وأي محاسب جديد سيكونان ممتنين.'],
                ],
                'pros' => [
                    'دليل نظيف يجعل ميزان المراجعة والتقارير مقروءة بنظرة.',
                    'حسابات الضريبة منفصلة وقياسية، فيمكن تسوية الإقرار مع الدفتر.',
                ],
                'cons' => [
                    'كثرة الحسابات سيئة كقلتها: عشرون حساب مصروفات لا يستخدمها أحد باتساق مجرد ضجيج.',
                    'التعطيل يغلب الحذف. حساب له تاريخ يجب أن يبقى مقروءًا للأبد.',
                ],
                'tip' => 'قبل إضافة حساب، ابحث في الدليل عن موجود يعني نفس الشيء أصلًا. أغلب فوضى الأدلة مكررات بأسماء مختلفة.',
            ],
        ],

        'journals' => [
            'en' => [
                'title' => 'Journal entries guide',
                'intro' => 'The journal is the dated register of every balanced entry. Most entries here were written by documents, not by people. Manual journals are for what documents cannot say: the owner putting money in, depreciation, reclassifying a cost, year end adjustments. The system refuses to save an entry whose debits do not equal its credits.',
                'fields' => [
                    ['Date', 'The date the entry belongs to. It places the entry in a period; a journal dated into a closed or filed period rewrites finished history.'],
                    ['Notes', 'Why this entry exists. A manual journal without a reason is a mystery you are leaving for the auditor and for yourself.'],
                    ['Line: Account', 'The account each side of the entry touches. Debits increase assets and expenses; credits increase income, liabilities and capital.'],
                    ['Line: Debit and Credit', 'Each line is one side. The entry saves only when the two columns agree to the halala.'],
                ],
                'pros' => [
                    'Every figure in the books can be explained entry by entry.',
                    'The balance check makes the most common bookkeeping slip impossible.',
                    'Manual adjustments stay visible instead of being buried inside documents.',
                ],
                'cons' => [
                    'A balanced entry can still be wrong: right amounts, wrong accounts, passes every check and bends the reports.',
                    'Never use a manual journal to fix a document. The document and its journal would then disagree, and the VAT return follows the documents.',
                ],
                'tip' => 'Write the note before the numbers: one sentence saying what happened in the real world. If the sentence is hard to write, the entry is probably wrong.',
            ],
            'ar' => [
                'title' => 'دليل قيود اليومية',
                'intro' => 'اليومية هي السجل المؤرخ لكل قيد متوازن. أغلب القيود هنا كتبتها المستندات لا البشر. القيود اليدوية لما لا تقوله المستندات: إدخال المالك مالًا، الإهلاك، إعادة تصنيف تكلفة، تسويات نهاية السنة. النظام يرفض حفظ قيد لا يساوي مدينه دائنه.',
                'fields' => [
                    ['التاريخ', 'التاريخ الذي ينتمي له القيد. يضع القيد في فترة؛ قيد يؤرخ في فترة مغلقة أو مقدَّمة يعيد كتابة تاريخ منتهٍ.'],
                    ['ملاحظات', 'لماذا وُجد هذا القيد. قيد يدوي بلا سبب لغز تتركه للمدقق ولنفسك.'],
                    ['السطر: الحساب', 'الحساب الذي يمسه كل طرف من القيد. المدين يزيد الأصول والمصروفات؛ والدائن يزيد الإيرادات والخصوم ورأس المال.'],
                    ['السطر: مدين ودائن', 'كل سطر طرف واحد. يُحفظ القيد فقط عندما تتفق العمودان حتى الهللة.'],
                ],
                'pros' => [
                    'كل رقم في الدفاتر يمكن تفسيره قيدًا بقيد.',
                    'فحص التوازن يجعل زلة مسك الدفاتر الأشهر مستحيلة.',
                    'التسويات اليدوية تبقى ظاهرة بدل أن تُدفن داخل المستندات.',
                ],
                'cons' => [
                    'قيد متوازن قد يبقى خاطئًا: مبالغ صحيحة وحسابات خاطئة، يجتاز كل فحص ويثني التقارير.',
                    'لا تستخدم قيدًا يدويًا أبدًا لإصلاح مستند. المستند وقيده سيختلفان حينها، والإقرار الضريبي يتبع المستندات.',
                ],
                'tip' => 'اكتب الملاحظة قبل الأرقام: جملة واحدة تقول ما حدث في العالم الحقيقي. إذا صعبت كتابة الجملة فالقيد غالبًا خاطئ.',
            ],
        ],

        'ledger' => [
            'en' => [
                'title' => 'General ledger guide',
                'intro' => 'The ledger opens one account and shows every entry that touched it, with a running balance. It is the answer machine of the whole system: any strange number in any report is explained here, line by line, each line traceable to its journal and its document.',
                'fields' => [
                    ['Account', 'The account you are examining. Start from the account whose balance surprised you, not from the one you understand.'],
                    ['Entries and running balance', 'Each row is one journal line in date order, and the balance after it. A jump you cannot explain is an entry you have not read yet.'],
                ],
                'pros' => [
                    'Complete traceability: report figure to ledger, ledger to journal, journal to document.',
                    'Errors are found at the exact entry where the story stops making sense.',
                ],
                'cons' => [
                    'The ledger shows what was posted, not what should have been. A missing document leaves no trace here; absence is checked against bank statements and paper, not the ledger.',
                ],
                'tip' => 'Read the ledger of the VAT accounts before every filing. Output and input VAT here must tell the same story as the return boxes.',
            ],
            'ar' => [
                'title' => 'دليل دفتر الأستاذ',
                'intro' => 'الأستاذ يفتح حسابًا واحدًا ويُظهر كل قيد مسّه، مع رصيد جارٍ. هو آلة الإجابة في النظام كله: أي رقم غريب في أي تقرير يُفسَّر هنا سطرًا بسطر، وكل سطر قابل للتتبع إلى قيده ومستنده.',
                'fields' => [
                    ['الحساب', 'الحساب الذي تفحصه. ابدأ من الحساب الذي فاجأك رصيده لا من الذي تفهمه.'],
                    ['القيود والرصيد الجاري', 'كل صف سطر قيد واحد بترتيب التاريخ، والرصيد بعده. قفزة لا تستطيع تفسيرها هي قيد لم تقرأه بعد.'],
                ],
                'pros' => [
                    'تتبع كامل: رقم التقرير إلى الأستاذ، والأستاذ إلى اليومية، واليومية إلى المستند.',
                    'الأخطاء تُوجد عند القيد بالضبط حيث تتوقف القصة عن أن تكون منطقية.',
                ],
                'cons' => [
                    'الأستاذ يُظهر ما رُحّل لا ما كان يجب أن يُرحّل. مستند مفقود لا يترك أثرًا هنا؛ الغياب يُفحص مقابل كشوف البنك والورق لا الأستاذ.',
                ],
                'tip' => 'اقرأ أستاذ حسابات الضريبة قبل كل تقديم. ضريبتا المخرجات والمدخلات هنا يجب أن ترويا نفس قصة خانات الإقرار.',
            ],
        ],

        'trial-balance' => [
            'en' => [
                'title' => 'Trial balance guide',
                'intro' => 'The trial balance lists every account balance on one page, debit column against credit column. The two totals must be equal, and in Mizan they always are, because unbalanced entries cannot exist. Read it for sanity, not for comfort: it proves arithmetic, and it shows at a glance whether account balances look like the business you know.',
                'fields' => [
                    ['Account balances', 'Assets and expenses normally sit on the debit side; liabilities, capital and income on the credit side. An account sitting on the wrong side is a question, not a decoration.'],
                    ['Debit and credit totals', 'The two totals at the foot of the page. Equality is guaranteed by the system; your job is judging whether each individual balance is believable.'],
                ],
                'pros' => [
                    'The fastest health check in accounting: one page, every balance, no hiding.',
                    'Feeds the balance sheet and profit and loss directly, so what you check here is what reports will say.',
                ],
                'cons' => [
                    'A balanced trial balance can still contain wrong accounts, wrong periods and missing documents. It is a necessary check, never a sufficient one.',
                ],
                'tip' => 'Scan for three things: negative balances where none belong, round numbers that look typed rather than earned, and accounts that should have moved this month and did not.',
            ],
            'ar' => [
                'title' => 'دليل ميزان المراجعة',
                'intro' => 'ميزان المراجعة يسرد كل أرصدة الحسابات في صفحة واحدة، عمود المدين مقابل عمود الدائن. الإجماليان يجب أن يتساويا، وفي ميزان يتساويان دائمًا لأنه لا يمكن أن توجد قيود غير متوازنة. اقرأه للعقل لا للطمأنينة: يثبت الحساب، ويُظهر بنظرة إن كانت أرصدة الحسابات تشبه العمل الذي تعرفه.',
                'fields' => [
                    ['أرصدة الحسابات', 'الأصول والمصروفات تجلس عادة في جهة المدين؛ والخصوم ورأس المال والإيرادات في جهة الدائن. حساب يجلس في الجهة الخاطئة سؤال لا زخرفة.'],
                    ['إجماليا المدين والدائن', 'الإجماليان في أسفل الصفحة. المساواة مضمونة من النظام؛ مهمتك الحكم على قابلية تصديق كل رصيد فردي.'],
                ],
                'pros' => [
                    'أسرع فحص صحة في المحاسبة: صفحة واحدة، كل الأرصدة، لا اختباء.',
                    'يغذي الميزانية وقائمة الدخل مباشرة، فما تتحقق منه هنا هو ما ستقوله التقارير.',
                ],
                'cons' => [
                    'ميزان متوازن قد يحتوي حسابات خاطئة وفترات خاطئة ومستندات مفقودة. هو فحص ضروري أبدًا لا كافٍ.',
                ],
                'tip' => 'امسح بحثًا عن ثلاثة أشياء: أرصدة سالبة حيث لا تنتمي، أرقام مدوّرة تبدو مكتوبة لا مكتسبة، وحسابات كان يجب أن تتحرك هذا الشهر ولم تتحرك.',
            ],
        ],

        'projects' => [
            'en' => [
                'title' => 'Projects guide',
                'intro' => 'A project is one customer job: it holds the tasks the work breaks into, the people assigned, their rates, and every hour logged against it. The billing method decides how logged time turns into money, so pick it before the first hour is logged.',
                'fields' => [
                    ['Billing method', 'Fixed Cost for Project bills the project cost once, whatever the hours. Based on Project Hours multiplies all hours by one rate. Based on Task Hours uses each task rate. Based on Staff Hours uses each person rate.'],
                    ['Cost, revenue and hours budgets', 'Your own yardsticks. The performance reports compare logged hours and billed value against them, so a drifting job shows early.'],
                    ['Tasks', 'The pieces of work people log time against. A task can be billable or not, and carries its own rate when billing is by task hours.'],
                    ['Users and rates', 'The people on the job and what each costs per hour. Staff billing and the profitability report both read these rates.'],
                ],
                'pros' => [
                    'You see a job losing money while there is still time to fix it, not after it ends.',
                    'Hours, value and booked expenses meet in one place per customer job.',
                ],
                'cons' => [
                    'A project only tells the truth if people log time the same day; a week of memory entries is fiction.',
                    'Changing the billing method halfway revalues all the hours already logged.',
                ],
                'tip' => 'Set the hours budget honestly at the start. The Projects Performance Summary then flags the job the week it crosses the line.',
            ],
            'ar' => [
                'title' => 'دليل المشاريع',
                'intro' => 'المشروع هو عمل واحد لعميل: يجمع المهام التي ينقسم إليها العمل، والأشخاص المعيّنين، وأسعارهم، وكل ساعة تُسجَّل عليه. طريقة الفوترة تقرر كيف يتحول الوقت المسجل إلى مال، فاخترها قبل تسجيل أول ساعة.',
                'fields' => [
                    ['طريقة الفوترة', 'التكلفة الثابتة للمشروع تفوتر تكلفة المشروع مرة واحدة مهما كانت الساعات. حسب ساعات المشروع تضرب كل الساعات بسعر واحد. حسب ساعات المهمة تستخدم سعر كل مهمة. حسب ساعات الموظف تستخدم سعر كل شخص.'],
                    ['ميزانيات التكلفة والإيراد والساعات', 'مقاييسك الخاصة. تقارير الأداء تقارن الساعات المسجلة والقيمة المفوترة بها، فيظهر انحراف العمل مبكرًا.'],
                    ['المهام', 'أجزاء العمل التي يسجل الناس الوقت عليها. المهمة قد تكون قابلة للفوترة أو لا، وتحمل سعرها الخاص عندما تكون الفوترة بساعات المهمة.'],
                    ['المستخدمون والأسعار', 'الأشخاص على العمل وتكلفة كل منهم بالساعة. فوترة الموظفين وتقرير الربحية يقرآن هذه الأسعار.'],
                ],
                'pros' => [
                    'ترى العمل الخاسر وهو ما يزال قابلًا للإصلاح، لا بعد انتهائه.',
                    'الساعات والقيمة والمصروفات المحجوزة تجتمع في مكان واحد لكل عمل عميل.',
                ],
                'cons' => [
                    'المشروع لا يقول الحقيقة إلا إذا سجل الناس الوقت في نفس اليوم؛ إدخالات ذاكرة أسبوع كامل خيال.',
                    'تغيير طريقة الفوترة في المنتصف يعيد تقييم كل الساعات المسجلة أصلًا.',
                ],
                'tip' => 'ضع ميزانية الساعات بصدق من البداية. ملخص أداء المشاريع عندها ينبهك في الأسبوع الذي يتجاوز فيه العمل الحد.',
            ],
        ],
        'timesheet' => [
            'en' => [
                'title' => 'Timesheet guide',
                'intro' => 'The timesheet is the raw record of who worked on what, for how long, and whether that time can be charged to the customer. Everything in Time Tracking reports is built from these entries, so their quality is the whole game.',
                'fields' => [
                    ['Time spent (HH:MM)', 'Hours and minutes, like 02:30 for two and a half hours. Minutes must be under 60.'],
                    ['Billable', 'Billable time can be charged on; non-billable time is your own cost, like internal meetings. The Yet to Invoice view is billable time not yet put on an invoice.'],
                    ['Task', 'The project task the time belongs to. Its rate drives billing when the project bills by task hours.'],
                ],
                'pros' => [
                    'Disputes about hours end: the entry, the date and the person are all on record.',
                    'The billable share per project shows where unpaid effort leaks.',
                ],
                'cons' => [
                    'Entries cannot be edited after saving in this version; a wrong entry is deleted and logged again, which is deliberate so the record stays clean.',
                ],
                'tip' => 'Log time at the end of the day, not the end of the month. Same day entries are the only ones anyone can defend.',
            ],
            'ar' => [
                'title' => 'دليل سجل الوقت',
                'intro' => 'سجل الوقت هو السجل الخام لمن عمل على ماذا، ولكم من الوقت، وهل يمكن تحميل ذلك الوقت على العميل. كل تقارير تتبع الوقت تُبنى من هذه الإدخالات، فجودتها هي كل اللعبة.',
                'fields' => [
                    ['الوقت المستغرق (HH:MM)', 'ساعات ودقائق، مثل 02:30 لساعتين ونصف. الدقائق يجب أن تكون أقل من 60.'],
                    ['قابل للفوترة', 'الوقت القابل للفوترة يمكن تحميله؛ والوقت غير القابل تكلفتك الخاصة، مثل الاجتماعات الداخلية. عرض «لم يُفوتر بعد» هو الوقت القابل للفوترة الذي لم يوضع على فاتورة بعد.'],
                    ['المهمة', 'مهمة المشروع التي ينتمي إليها الوقت. سعرها يقود الفوترة عندما يفوتر المشروع بساعات المهمة.'],
                ],
                'pros' => [
                    'تنتهي النزاعات حول الساعات: الإدخال والتاريخ والشخص كلها مسجلة.',
                    'حصة الوقت القابل للفوترة لكل مشروع تظهر أين يتسرب الجهد غير المدفوع.',
                ],
                'cons' => [
                    'لا يمكن تعديل الإدخالات بعد الحفظ في هذا الإصدار؛ الإدخال الخاطئ يُحذف ويُسجل من جديد، وهذا مقصود ليبقى السجل نظيفًا.',
                ],
                'tip' => 'سجل الوقت في نهاية اليوم لا نهاية الشهر. إدخالات نفس اليوم هي الوحيدة التي يمكن لأي شخص الدفاع عنها.',
            ],
        ],
        'budgets' => [
            'en' => [
                'title' => 'Budgets guide',
                'intro' => 'A budget is the year written down before it happens: what each account should receive or spend, month by month. The Budget vs Actuals report then holds the real journal balances against it. A budget changes nothing in the books; it is a measuring stick, not a lock.',
                'fields' => [
                    ['Fiscal year and period', 'The year the plan covers. Amounts are always entered per month; the period setting is how you think about the plan, in months, quarters, halves or the whole year.'],
                    ['Amounts per account', 'Only accounts with at least one non zero month are saved. Planned income sits on income accounts, planned spending on expense accounts.'],
                ],
                'pros' => [
                    'Overspending shows in the month it happens, against a number you chose yourself.',
                    'Banks and partners read a budget as a sign the business is steered, not drifting.',
                ],
                'cons' => [
                    'A budget copied from last year without thinking is worse than none: it blesses old habits.',
                    'Actuals come from the journal, so documents entered late make a month look better than it was.',
                ],
                'tip' => 'Review Budget vs Actuals in the first week of each month, while the difference can still change the next month.',
            ],
            'ar' => [
                'title' => 'دليل الميزانيات',
                'intro' => 'الميزانية هي السنة مكتوبة قبل حدوثها: ما يجب أن يستلمه أو ينفقه كل حساب، شهرًا بشهر. تقرير الميزانية مقابل الفعلي عندها يقارن أرصدة القيود الحقيقية بها. الميزانية لا تغير شيئًا في الدفاتر؛ هي عصا قياس لا قفل.',
                'fields' => [
                    ['السنة المالية والفترة', 'السنة التي يغطيها التخطيط. المبالغ تُدخل دائمًا شهريًا؛ وإعداد الفترة هو كيف تفكر في الخطة: أشهر أو أرباع أو أنصاف أو السنة كلها.'],
                    ['المبالغ لكل حساب', 'تُحفظ فقط الحسابات التي فيها شهر واحد غير صفري على الأقل. الدخل المخطط على حسابات الإيراد، والإنفاق المخطط على حسابات المصروفات.'],
                ],
                'pros' => [
                    'يظهر الإنفاق الزائد في الشهر الذي يحدث فيه، مقابل رقم اخترته بنفسك.',
                    'تقرأ البنوك والشركاء الميزانية كعلامة أن العمل يُقاد ولا ينجرف.',
                ],
                'cons' => [
                    'ميزانية منسوخة من السنة الماضية دون تفكير أسوأ من لا شيء: تبارك العادات القديمة.',
                    'الفعلي يأتي من القيود، فالمستندات المدخلة متأخرًا تجعل الشهر يبدو أفضل مما كان.',
                ],
                'tip' => 'راجع الميزانية مقابل الفعلي في الأسبوع الأول من كل شهر، حين يستطيع الفرق أن يغير الشهر التالي.',
            ],
        ],
        'documents' => [
            'en' => [
                'title' => 'Documents guide',
                'intro' => 'Documents is the filing cabinet inside the books: supplier contracts, receipts, bank statements and anything a future audit might ask for, kept in folders next to the numbers they support.',
                'fields' => [
                    ['Inboxes: Files and Bank Statements', 'The two standing inboxes. Bank statements belong in theirs, so the person reconciling knows where to look.'],
                    ['Folders', 'Your own folders sit under the inboxes. A file lives in exactly one folder; moving it is free, so file by where you will look for it, not where it came from.'],
                    ['Trash', 'Deleting is soft: the file goes to Trash and can be restored. Delete forever is the only final step, and it removes the stored file as well.'],
                ],
                'pros' => [
                    'When ZATCA or an auditor asks for the paper behind a number, it is in the same system as the number.',
                    'Statements stop living in one person inbox or phone.',
                ],
                'cons' => [
                    'Files here are company records: anyone with company access can download them, so keep personal files out.',
                    'Storage is on this server; very large archives belong in proper backup storage as well.',
                ],
                'tip' => 'Upload the bank statement the day it arrives, into Bank Statements, before reconciling. The habit makes month end short.',
            ],
            'ar' => [
                'title' => 'دليل المستندات',
                'intro' => 'المستندات هي خزانة الملفات داخل الدفاتر: عقود الموردين والإيصالات وكشوف البنوك وأي شيء قد يطلبه تدقيق مستقبلي، محفوظة في مجلدات بجانب الأرقام التي تدعمها.',
                'fields' => [
                    ['البريدان: الملفات وكشوف البنوك', 'البريدان الدائمان. كشوف البنوك مكانها بريدها، ليعرف من يسوّي أين يبحث.'],
                    ['المجلدات', 'مجلداتك الخاصة تحت البريدين. الملف يعيش في مجلد واحد بالضبط؛ نقله مجاني، فرتّب حسب حيث ستبحث عنه لا حيث جاء منه.'],
                    ['سلة المهملات', 'الحذف ناعم: يذهب الملف إلى السلة ويمكن استرجاعه. الحذف النهائي هو الخطوة الوحيدة النهائية، ويزيل الملف المخزن أيضًا.'],
                ],
                'pros' => [
                    'عندما تطلب هيئة الزكاة أو مدقق الورقة خلف رقم، تكون في نفس النظام الذي فيه الرقم.',
                    'تتوقف الكشوف عن العيش في بريد شخص واحد أو هاتفه.',
                ],
                'cons' => [
                    'الملفات هنا سجلات شركة: أي شخص لديه صلاحية الشركة يستطيع تنزيلها، فأبق الملفات الشخصية خارجًا.',
                    'التخزين على هذا الخادم؛ الأرشيفات الكبيرة جدًا مكانها أيضًا تخزين نسخ احتياطي مناسب.',
                ],
                'tip' => 'ارفع كشف البنك يوم وصوله، في كشوف البنوك، قبل التسوية. هذه العادة تقصّر نهاية الشهر.',
            ],
        ],
        'vat' => [
            'en' => [
                'title' => 'VAT return guide',
                'intro' => 'This screen builds the ZATCA VAT return from your real documents: the 16 boxes. Boxes 1 to 5 collect sales by kind, box 6 totals them; boxes 7 to 11 collect purchases and imports, box 12 totals them; box 13 is total output VAT, box 14 total input VAT, box 15 corrections from a previous period, and box 16 is the net: what you pay ZATCA, or the credit you carry forward or claim back. Mizan prepares the return; filing itself happens on the ZATCA portal.',
                'fields' => [
                    ['Period', 'The month or quarter being prepared. Monthly filing applies only above SAR 40 million of annual taxable supplies; most companies file quarterly. Every document is included by its own date, so check the period before trusting any box.'],
                    ['Box 1: Standard rated sales', 'Domestic sales at 15% and their VAT. Most local B2B and B2C sales live here.'],
                    ['Box 2: Sales to GCC registered customers', 'Sales to customers registered in other GCC states, treated like zero rated, with their registration numbers as evidence.'],
                    ['Box 3: Zero rated domestic sales', 'Domestic supplies the law rates at 0%, such as qualifying transport and medicines. Zero rated keeps input VAT claimable.'],
                    ['Box 4: Exports', 'Goods and services exported outside the Kingdom at 0%. Customs and shipping documents are the evidence; without them the sale is a 15% sale.'],
                    ['Box 5: Exempt sales', 'Sales outside VAT entirely, such as residential rent and local passenger transport. Input VAT on costs of these sales is not claimable.'],
                    ['Boxes 7 to 11: Purchases', 'Standard purchases at 15%, imports with VAT paid at customs (box 8), imports under the reverse charge (box 9), and zero rated and exempt purchases. Box 9 needs the matching output entry too: reverse charge VAT appears as both output and input.'],
                    ['Adjust a box', 'A manual correction to a box amount, with the adjustment shown separately. Adjustments exist for genuine corrections; using them to force a total is falsifying a return.'],
                    ['Mark as filed', 'Locks the return and posts the settlement journal: output and input VAT accounts are closed into VAT payable. Reopen reverses it. File on the portal first or in the same sitting; the two must tell one story.'],
                    ['Return actions (PDF)', 'The printable return for your records and for the person who types it into the portal.'],
                ],
                'pros' => [
                    'The return is arithmetic over documents you already entered, so filing stops being a monthly research project.',
                    'Every box can be traced back through reports and the ledger to documents.',
                    'The settlement journal keeps the ledger and the return permanently reconciled.',
                ],
                'cons' => [
                    'The boxes are only as honest as the documents: wrong transaction types and wrong taxes flow straight into the return.',
                    'Boxes 2, 4, 8 and 9 depend on document detail like customer kind and import evidence. If those were not captured when the document was made, the box stays empty and the benefit is lost.',
                    'Late filing costs 5 to 25 percent of the tax due, and late payment 5 percent per month. The deadline is the last day of the month after the period, and a nil return is still a required return.',
                ],
                'tip' => 'Before marking filed, run the VAT reconciliation report, compare box 16 with the dashboard estimate, and explain any difference in one sentence. If you cannot, do not file yet.',
            ],
            'ar' => [
                'title' => 'دليل الإقرار الضريبي',
                'intro' => 'هذه الشاشة تبني إقرار ضريبة القيمة المضافة لزاتكا من مستنداتك الحقيقية: الخانات الست عشرة. الخانات 1 إلى 5 تجمع المبيعات حسب النوع، والخانة 6 تجمعها؛ والخانات 7 إلى 11 تجمع المشتريات والواردات، والخانة 12 تجمعها؛ والخانة 13 إجمالي ضريبة المخرجات، و14 إجمالي ضريبة المدخلات، و15 تصحيحات من فترة سابقة، و16 هي الصافي: ما تدفعه لزاتكا أو الرصيد الذي ترحّله أو تسترجعه. ميزان يجهّز الإقرار؛ والتقديم نفسه يحدث على بوابة زاتكا.',
                'fields' => [
                    ['الفترة', 'الشهر أو الربع الجاري تجهيزه. التقديم الشهري ينطبق فقط فوق 40 مليون ريال من التوريدات الخاضعة سنويًا؛ أغلب الشركات تقدّم ربعيًا. كل مستند يُضمّن بتاريخه، فتحقق من الفترة قبل الوثوق بأي خانة.'],
                    ['خانة 1: مبيعات خاضعة قياسية', 'المبيعات المحلية بمعدل 15% وضريبتها. أغلب المبيعات المحلية للأعمال والمستهلكين تعيش هنا.'],
                    ['خانة 2: مبيعات لعملاء مسجلين خليجيًا', 'مبيعات لعملاء مسجلين في دول خليجية أخرى، تعامل كالصفرية، وأرقام تسجيلهم هي الدليل.'],
                    ['خانة 3: مبيعات محلية صفرية', 'توريدات محلية يقيّمها القانون بصفر، كالنقل المؤهل والأدوية. الصفرية تُبقي ضريبة المدخلات قابلة للاسترجاع.'],
                    ['خانة 4: الصادرات', 'سلع وخدمات مصدّرة خارج المملكة بصفر. مستندات الجمارك والشحن هي الدليل؛ وبدونها البيعة بيعة 15%.'],
                    ['خانة 5: مبيعات معفاة', 'مبيعات خارج الضريبة كليًا، كالإيجار السكني ونقل الركاب المحلي. ضريبة مدخلات تكاليف هذه المبيعات غير قابلة للاسترجاع.'],
                    ['الخانات 7 إلى 11: المشتريات', 'مشتريات قياسية بـ15%، وواردات دُفعت ضريبتها في الجمارك (خانة 8)، وواردات بآلية الاحتساب العكسي (خانة 9)، ومشتريات صفرية ومعفاة. الخانة 9 تحتاج قيد المخرجات المقابل أيضًا: ضريبة الاحتساب العكسي تظهر مدخلات ومخرجات معًا.'],
                    ['تعديل خانة', 'تصحيح يدوي لمبلغ خانة، يظهر التعديل منفصلًا. التعديلات وُجدت لتصحيحات حقيقية؛ استخدامها لفرض إجمالي هو تزوير إقرار.'],
                    ['اعتماد كمقدَّم', 'يقفل الإقرار ويرحّل قيد التسوية: تُغلق حسابات ضريبة المخرجات والمدخلات في الضريبة المستحقة. إعادة الفتح تعكس ذلك. قدّم على البوابة أولًا أو في نفس الجلسة؛ يجب أن يروي الاثنان قصة واحدة.'],
                    ['إجراءات الإقرار (PDF)', 'الإقرار القابل للطباعة لسجلاتك ولمن يكتبه في البوابة.'],
                ],
                'pros' => [
                    'الإقرار حساب على مستندات أدخلتها أصلًا، فيتوقف التقديم عن كونه مشروع بحث شهريًا.',
                    'كل خانة يمكن تتبعها عبر التقارير والأستاذ إلى المستندات.',
                    'قيد التسوية يبقي الدفتر والإقرار متسقين دائمًا.',
                ],
                'cons' => [
                    'الخانات صادقة بقدر صدق المستندات: أنواع المعاملات والضرائب الخاطئة تتدفق مباشرة إلى الإقرار.',
                    'الخانات 2 و4 و8 و9 تعتمد على تفاصيل المستند كنوع العميل ودليل الاستيراد. إن لم تُسجَّل عند صنع المستند بقيت الخانة فارغة وضاعت الفائدة.',
                    'التقديم المتأخر يكلف 5 إلى 25 بالمئة من الضريبة المستحقة، والدفع المتأخر 5 بالمئة شهريًا. الموعد آخر يوم من الشهر التالي للفترة، والإقرار الصفري ما زال إقرارًا مطلوبًا.',
                ],
                'tip' => 'قبل الاعتماد كمقدَّم، شغّل تقرير تسوية الضريبة، وقارن الخانة 16 بتقدير لوحة المعلومات، وفسّر أي فرق في جملة واحدة. إن لم تستطع فلا تقدّم بعد.',
            ],
        ],

        'reports' => [
            'en' => [
                'title' => 'Reports guide',
                'intro' => 'Reports are the books, read forty seven ways, arranged in folders the way an accountant looks for them: Business Overview, Sales, Receivables, Payables, Purchases and Expenses, Taxes, Banking, Accountant and more. Profit and loss, balance sheet, trial balance, general ledger, aging summaries and details, VAT reports and forecasts, each printable as PDF. A folder can also list a report that belongs to a subsystem Mizan does not have yet; it is marked honestly instead of being filled with invented numbers. A report never invents anything: it is the same journals and documents, grouped for a question.',
                'fields' => [
                    ['Profit and Loss', 'Income minus expenses for a period. It answers: did the business earn, and from what. Remember it is accrual: invoices count when issued, not when paid.'],
                    ['Balance Sheet', 'What the company owns, owes and is worth at a moment. Assets must equal liabilities plus capital; if they do not, something structural is wrong.'],
                    ['VAT Reconciliation', 'Compares the VAT return boxes with the VAT accounts in the ledger. Any difference is a document problem to find before filing, not a number to accept.'],
                    ['Sales and Purchases summaries', 'Documents grouped by customer, supplier or item. This is where pricing patterns and your biggest relationships become visible.'],
                    ['Receivables and Payables aging', 'Who owes you and whom you owe, by age. The collection call list and the payment planning list, in one view each.'],
                    ['PDF export', 'The frozen copy for the bank, the partner or the file. A PDF is a photograph of the books at that moment; it does not update when the books do.'],
                ],
                'pros' => [
                    'Every question a bank, partner or auditor asks is one of these reports, already prepared.',
                    'Because reports read live data, a correction in a document is reflected everywhere at once.',
                ],
                'cons' => [
                    'A report is only as current as the last document entered. Printing the profit and loss before the month expenses are in is printing fiction.',
                    'Old PDFs never change. Never send a reprinted report and an old PDF of the same period into the same conversation.',
                ],
                'tip' => 'At month end, read the reports in this order: VAT reconciliation, profit and loss, aging, balance sheet. Ten minutes, and you know the month.',
            ],
            'ar' => [
                'title' => 'دليل التقارير',
                'intro' => 'التقارير هي الدفاتر مقروءة بسبع وأربعين طريقة، مرتبة في مجلدات كما يبحث عنها المحاسب: نظرة عامة على العمل، المبيعات، الذمم المدينة، الذمم الدائنة، المشتريات والمصروفات، الضرائب، البنوك، المحاسب، وأكثر. قائمة الدخل، الميزانية، ميزان المراجعة، دفتر الأستاذ، ملخصات وتفاصيل الأعمار، تقارير الضريبة والتوقعات، كل منها قابل للطباعة PDF. وقد يعرض المجلد تقريرًا يخص نظامًا فرعيًا لا يملكه ميزان بعد؛ يُعلَّم بصراحة بدل ملئه بأرقام مخترعة. التقرير لا يخترع شيئًا أبدًا: هو نفس القيود والمستندات مجمعة لسؤال.',
                'fields' => [
                    ['قائمة الدخل', 'الإيرادات ناقص المصروفات لفترة. تجيب: هل ربح العمل ومن ماذا. تذكّر أنها بالاستحقاق: الفواتير تُحسب عند الإصدار لا عند الدفع.'],
                    ['الميزانية', 'ما تملكه الشركة وما عليها وقيمتها في لحظة. الأصول يجب أن تساوي الخصوم زائد رأس المال؛ إن لم تتساوَ فثمة خطأ بنيوي.'],
                    ['تسوية الضريبة', 'تقارن خانات الإقرار الضريبي مع حسابات الضريبة في الأستاذ. أي فرق هو مشكلة مستند تُوجد قبل التقديم لا رقم يُقبل.'],
                    ['ملخصات المبيعات والمشتريات', 'مستندات مجمعة حسب العميل أو المورد أو الصنف. هنا تصبح أنماط التسعير وأكبر علاقاتك ظاهرة.'],
                    ['أعمار الذمم المدينة والدائنة', 'من يدين لك ولمن تدين، حسب العمر. قائمة مكالمات التحصيل وقائمة تخطيط الدفع، في عرض واحد لكل منهما.'],
                    ['تصدير PDF', 'النسخة المجمدة للبنك أو الشريك أو الملف. الـPDF صورة للدفاتر في تلك اللحظة؛ لا يتحدث عندما تتحدث الدفاتر.'],
                ],
                'pros' => [
                    'كل سؤال يسأله بنك أو شريك أو مدقق هو أحد هذه التقارير مجهزًا أصلًا.',
                    'لأن التقارير تقرأ بيانات حية، تصحيح في مستند ينعكس في كل مكان دفعة واحدة.',
                ],
                'cons' => [
                    'التقرير حديث بقدر آخر مستند مدخل. طباعة قائمة الدخل قبل دخول مصروفات الشهر هي طباعة خيال.',
                    'ملفات PDF القديمة لا تتغير أبدًا. لا ترسل تقريرًا معاد طباعته وPDF قديمًا لنفس الفترة في نفس المحادثة.',
                ],
                'tip' => 'آخر الشهر، اقرأ التقارير بهذا الترتيب: تسوية الضريبة، قائمة الدخل، الأعمار، الميزانية. عشر دقائق وتعرف الشهر.',
            ],
        ],

        'settings' => [
            'en' => [
                'title' => 'Settings and Fatoora guide',
                'intro' => 'Settings hold the company identity that prints on every invoice and goes into every Fatoora file: legal name, VAT number and the full national address. The Fatoora section below them is the four step onboarding that connects this company to ZATCA: key and CSR, compliance certificate, compliance check, then the production certificate that makes Send to ZATCA real.',
                'fields' => [
                    ['Company name', 'The legal name exactly as registered. It prints on invoices and sits inside the signed XML, so a spelling difference from the commercial registration is a real problem.'],
                    ['VAT number', 'The 15 digit VAT registration number, starting and ending with 3 in Saudi Arabia. Every invoice, the CSR and the VAT return all carry this number. One wrong digit poisons everything quietly.'],
                    ['CR number', 'The commercial registration number, part of the company identity in the Fatoora data.'],
                    ['City, District, Street, Building number, Postal code', 'The structured address. A standard tax invoice expects a complete buyer and seller address; these fields are that address.'],
                    ['Short address (national address code)', 'The short national address code. It goes into the CSR and the invoice XML address block.'],
                    ['Default language and Currency', 'How the company sees the app and the currency its books are kept in. Currency here is SAR for a Saudi company; changing it does not convert existing documents.'],
                    ['Financial year starts', 'The month your accounting year begins. Reports and year comparisons follow it.'],
                    ['Fatoora environment', 'Sandbox for free testing with the dummy OTP, simulation for a full rehearsal with the real VAT number, production for live invoices. Never learn on production.'],
                    ['EGS unit name', 'The name of this invoicing unit or device as registered with ZATCA. Each unit has its own certificate and its own place in the hash chain.'],
                    ['OTP (in the onboarding steps)', 'The one time code from the company Fatoora portal. It belongs to the registered taxpayer, is valid for one hour and works once, for one unit. A developer cannot invent this code; it comes from the portal of the VAT registered company.'],
                ],
                'pros' => [
                    'Identity entered once flows everywhere: invoices, PDFs, XML, returns.',
                    'The step by step onboarding keeps certificates, checks and environments in the right order.',
                    'Sandbox testing costs nothing and risks nothing, because ZATCA developer portal is open to any developer.',
                ],
                'cons' => [
                    'A wrong VAT number or an incomplete address entered here repeats on every document until fixed, and documents already issued keep the error.',
                    'Live ZATCA acceptance needs the real company OTP from the Fatoora portal. Until the production step is done with that code, invoices carry the Phase 1 QR only.',
                    'Certificates are per unit. Moving to a new server or unit without its own onboarding breaks the signing chain.',
                ],
                'tip' => 'Complete the company identity first, test the whole onboarding in sandbox, rehearse in simulation, and only then take the production OTP, which expires in an hour, when you are ready to finish in one sitting.',
            ],
            'ar' => [
                'title' => 'دليل الإعدادات وفاتورة',
                'intro' => 'الإعدادات تحمل هوية الشركة التي تُطبع على كل فاتورة وتدخل كل ملف فاتورة: الاسم القانوني والرقم الضريبي والعنوان الوطني الكامل. وقسم فاتورة أسفلها هو خطوات التهيئة الأربع التي تصل هذه الشركة بزاتكا: المفتاح وطلب التوقيع، شهادة الامتثال، فحص الامتثال، ثم شهادة الإنتاج التي تجعل «إرسال إلى زاتكا» حقيقيًا.',
                'fields' => [
                    ['اسم الشركة', 'الاسم القانوني تمامًا كما هو مسجل. يُطبع على الفواتير ويجلس داخل XML الموقّع، فاختلاف إملائي عن السجل التجاري مشكلة حقيقية.'],
                    ['الرقم الضريبي', 'رقم التسجيل الضريبي من 15 خانة، يبدأ وينتهي بـ3 في السعودية. كل فاتورة وطلب التوقيع والإقرار يحمل هذا الرقم. خانة واحدة خاطئة تسمم كل شيء بهدوء.'],
                    ['رقم السجل التجاري', 'رقم السجل التجاري، جزء من هوية الشركة في بيانات فاتورة.'],
                    ['المدينة، الحي، الشارع، رقم المبنى، الرمز البريدي', 'العنوان المنظم. الفاتورة الضريبية القياسية تتوقع عنوانًا كاملًا للبائع والمشتري؛ هذه الحقول هي ذلك العنوان.'],
                    ['العنوان المختصر (رمز العنوان الوطني)', 'رمز العنوان الوطني القصير. يدخل في طلب التوقيع وكتلة عنوان XML للفاتورة.'],
                    ['اللغة الافتراضية والعملة', 'كيف ترى الشركة التطبيق والعملة التي تُمسك بها دفاترها. العملة هنا ريال للشركة السعودية؛ تغييرها لا يحوّل المستندات الموجودة.'],
                    ['بداية السنة المالية', 'الشهر الذي تبدأ فيه سنتك المحاسبية. التقارير ومقارنات السنوات تتبعه.'],
                    ['بيئة فاتورة', 'الصندوق الرملي للاختبار المجاني برمز وهمي، والمحاكاة لبروفة كاملة بالرقم الضريبي الحقيقي، والإنتاج للفواتير الحية. لا تتعلم أبدًا على الإنتاج.'],
                    ['اسم وحدة EGS', 'اسم وحدة أو جهاز الفوترة هذا كما هو مسجل لدى زاتكا. لكل وحدة شهادتها ومكانها في سلسلة البصمات.'],
                    ['رمز OTP (في خطوات التهيئة)', 'الرمز لمرة واحدة من بوابة فاتورة الخاصة بالشركة. ينتمي للمكلف المسجل، صالح لساعة واحدة ويعمل مرة واحدة لوحدة واحدة. لا يستطيع مطور اختراع هذا الرمز؛ يأتي من بوابة الشركة المسجلة ضريبيًا.'],
                ],
                'pros' => [
                    'الهوية تُدخل مرة وتتدفق في كل مكان: الفواتير وPDF وXML والإقرارات.',
                    'التهيئة خطوة بخطوة تُبقي الشهادات والفحوص والبيئات في الترتيب الصحيح.',
                    'اختبار الصندوق الرملي لا يكلف شيئًا ولا يخاطر بشيء، لأن بوابة مطور زاتكا مفتوحة لأي مطور.',
                ],
                'cons' => [
                    'رقم ضريبي خاطئ أو عنوان ناقص يُدخل هنا يتكرر على كل مستند حتى يُصلح، والمستندات الصادرة أصلًا تحتفظ بالخطأ.',
                    'القبول الحي لدى زاتكا يحتاج رمز الشركة الحقيقي من بوابة فاتورة. حتى تُنجز خطوة الإنتاج بذلك الرمز، تحمل الفواتير رمز المرحلة الأولى فقط.',
                    'الشهادات لكل وحدة. الانتقال إلى خادم أو وحدة جديدة دون تهيئتها الخاصة يكسر سلسلة التوقيع.',
                ],
                'tip' => 'أكمل هوية الشركة أولًا، اختبر التهيئة كلها في الصندوق الرملي، تدرّب في المحاكاة، وعندها فقط خذ رمز الإنتاج الذي ينتهي في ساعة عندما تكون جاهزًا للإنهاء في جلسة واحدة.',
            ],
        ],

        'users' => [
            'en' => [
                'title' => 'Company users guide',
                'intro' => 'These are the people inside this company who can sign in: the owner, accountants and staff. This list is separate from the platform super admin, who has a different login entirely and can be signed in at the same time in another tab. Roles decide what each person can touch, and every document remembers who made it.',
                'fields' => [
                    ['Full name', 'The person real name. It is the name attached to their work in the books.'],
                    ['Email', 'Their sign in address and where their password reset and verification codes go. It must be an inbox the person actually reads.'],
                    ['Role', 'Owner is the admin of this company and can do everything, including managing users. Accountant and other roles limit the damage a mistake, or a person, can do. Give the smallest role that lets each person work.'],
                    ['Status', 'Inactive users cannot sign in, but everything they created stays in the books with their name on it. Deactivate leavers the day they leave.'],
                ],
                'pros' => [
                    'Work is attributable: every document has an author.',
                    'Roles protect the dangerous corners, like user management and settings, from everyday accounts.',
                    'Separate platform and company logins mean support can be given without sharing the owner password.',
                ],
                'cons' => [
                    'Making everyone an owner removes every protection the roles exist for.',
                    'A shared login destroys attribution. If two people use one account, the books can no longer say who did anything.',
                ],
                'tip' => 'One person, one account, smallest workable role. Review this list whenever someone joins, changes job, or leaves.',
            ],
            'ar' => [
                'title' => 'دليل مستخدمي الشركة',
                'intro' => 'هؤلاء هم الأشخاص داخل هذه الشركة الذين يستطيعون تسجيل الدخول: المالك والمحاسبون والموظفون. هذه القائمة منفصلة عن مشرف المنصة العام الذي له دخول مختلف كليًا ويمكن أن يكون مسجلًا في نفس الوقت في تبويب آخر. الأدوار تقرر ما يستطيع كل شخص لمسه، وكل مستند يتذكر من صنعه.',
                'fields' => [
                    ['الاسم الكامل', 'اسم الشخص الحقيقي. هو الاسم المرتبط بعمله في الدفاتر.'],
                    ['البريد الإلكتروني', 'عنوان دخوله وحيث تذهب إعادة تعيين كلمته ورموز التحقق. يجب أن يكون صندوقًا يقرؤه الشخص فعليًا.'],
                    ['الدور', 'المالك هو مدير هذه الشركة ويستطيع كل شيء بما فيه إدارة المستخدمين. المحاسب والأدوار الأخرى تحدّ الضرر الذي يمكن أن يحدثه خطأ أو شخص. امنح أصغر دور يتيح لكل شخص العمل.'],
                    ['الحالة', 'المستخدمون غير النشطين لا يستطيعون الدخول، لكن كل ما أنشؤوه يبقى في الدفاتر بأسمائهم. عطّل المغادرين يوم مغادرتهم.'],
                ],
                'pros' => [
                    'العمل منسوب: كل مستند له مؤلف.',
                    'الأدوار تحمي الزوايا الخطيرة كإدارة المستخدمين والإعدادات من الحسابات اليومية.',
                    'انفصال دخول المنصة والشركة يعني إمكان تقديم الدعم دون مشاركة كلمة سر المالك.',
                ],
                'cons' => [
                    'جعل الجميع مالكين يزيل كل حماية وُجدت الأدوار لأجلها.',
                    'الدخول المشترك يدمر النسبة. إذا استخدم شخصان حسابًا واحدًا فلن تستطيع الدفاتر قول من فعل أي شيء.',
                ],
                'tip' => 'شخص واحد، حساب واحد، أصغر دور صالح. راجع هذه القائمة كلما انضم أحد أو تغير عمله أو غادر.',
            ],
        ],

        'subscription' => [
            'en' => [
                'title' => 'Subscription guide',
                'intro' => 'This screen shows the plan this company is on, what it includes, and its current state. Plans are managed by the platform admin; this page is where the company sees its own standing, limits and renewal position.',
                'fields' => [
                    ['Current plan', 'The plan and price the company is subscribed to, for example Starter, Professional or Accountant. Features across the app follow this plan.'],
                    ['Status and period', 'Whether the subscription is active, in trial or expired, and the dates of the current period. An expired plan is the first thing to check when a feature refuses to work.'],
                ],
                'pros' => [
                    'The company can see its own standing without asking support.',
                    'Trial and period dates make renewal a planned event instead of a surprise lockout.',
                ],
                'cons' => [
                    'Plan changes are made by the platform admin, not from this screen. If the plan looks wrong, it is a support conversation, not a setting.',
                ],
                'tip' => 'Check this page at the start of each month along with the dashboard, so a renewal never lands in the middle of return week.',
            ],
            'ar' => [
                'title' => 'دليل الاشتراك',
                'intro' => 'هذه الشاشة تُظهر الخطة التي عليها هذه الشركة وما تشمله وحالتها الحالية. الخطط يديرها مشرف المنصة؛ وهذه الصفحة حيث ترى الشركة وضعها وحدودها وموقف تجديدها.',
                'fields' => [
                    ['الخطة الحالية', 'الخطة والسعر المشترك بهما الشركة، مثل المبتدئة أو الاحترافية أو المحاسب. مزايا التطبيق كلها تتبع هذه الخطة.'],
                    ['الحالة والفترة', 'هل الاشتراك نشط أو تجريبي أو منتهٍ، وتواريخ الفترة الحالية. الاشتراك المنتهي هو أول ما تتحقق منه عندما ترفض ميزة العمل.'],
                ],
                'pros' => [
                    'الشركة ترى وضعها بنفسها دون سؤال الدعم.',
                    'تواريخ التجربة والفترة تجعل التجديد حدثًا مخططًا لا إغلاقًا مفاجئًا.',
                ],
                'cons' => [
                    'تغييرات الخطة يجريها مشرف المنصة لا من هذه الشاشة. إذا بدت الخطة خاطئة فهي محادثة دعم لا إعداد.',
                ],
                'tip' => 'تحقق من هذه الصفحة بداية كل شهر مع لوحة المعلومات، فلا يهبط تجديد أبدًا في وسط أسبوع الإقرار.',
            ],
        ],

        'purchases' => [
            'en' => [
                'title' => 'Purchase bills guide',
                'intro' => 'A bill is your supplier invoice entered into your books. It is the source of your input VAT: the VAT on bills and expenses is what you claim back against the VAT you charged customers. A bill posts Dr Purchases or Stock, Dr Input VAT, Cr Supplier, and opens the amount you owe.',
                'fields' => [
                    ['Vendor', 'The supplier who issued the invoice. Their VAT number on the contact record is part of your evidence that the input VAT is claimable.'],
                    ['Bill number', 'Automatic in your books. The supplier own invoice number belongs in your records too, so the two can be matched in an audit.'],
                    ['Bill date', 'The date on the supplier invoice. It decides which return period the input VAT falls into.'],
                    ['Due date', 'When the supplier expects payment. It drives your payables planning, not the tax.'],
                    ['Item tax preference', 'Exclusive if the supplier prices are before VAT, inclusive if their invoice totals already contain it. Read the supplier invoice total and make the screen agree with it to the halala.'],
                    ['Lines', 'Use the item cost prices. Quantities and rates must match the supplier paper exactly, line by line.'],
                    ['Line: Tax', 'The VAT the supplier charged on that line. If the supplier charged none, choose zero or exempt as their invoice shows; never add VAT the supplier did not charge.'],
                    ['Discount level', 'Item level discounts live on the lines. Transaction level takes one percentage off the whole bill.'],
                    ['Transaction discount %', 'The whole bill discount percentage, applied before or after tax depending on the next option, exactly as the supplier invoice shows it.'],
                    ['Discount after tax', 'Tick only if the supplier calculated the discount on the VAT inclusive total. A wrong tick here moves your input VAT by a small, hard to find amount.'],
                ],
                'pros' => [
                    'Input VAT is collected automatically into the right return boxes.',
                    'Supplier balances and payment due dates stay exact.',
                    'The bill, its journal and its VAT are one entry, not three.',
                ],
                'cons' => [
                    'Claiming input VAT needs a valid tax invoice from the supplier. A bill typed from a delivery note or a proforma does not support the claim.',
                    'Input VAT on purchases used for exempt sales is not claimable. If your business mixes taxable and exempt sales, the accountant must review bills before the return.',
                    'Typing the supplier total wrong by even a small amount makes the banking match fail later, far from the real mistake.',
                ],
                'tip' => 'Enter bills from the supplier invoice itself, never from memory or a photo of a summary, and compare the bill total with the paper total before saving.',
            ],
            'ar' => [
                'title' => 'دليل فواتير المشتريات',
                'intro' => 'فاتورة المشتريات هي فاتورة موردك مدخلة في دفاترك. هي مصدر ضريبة مدخلاتك: ضريبة الفواتير والمصروفات هي ما تسترجعه مقابل الضريبة التي حمّلتها للعملاء. ترحّل الفاتورة: مدين المشتريات أو المخزون، مدين ضريبة المدخلات، دائن المورد، وتفتح المبلغ المستحق عليك.',
                'fields' => [
                    ['المورد', 'المورد الذي أصدر الفاتورة. رقمه الضريبي في سجل جهة الاتصال جزء من دليلك على قابلية استرجاع ضريبة المدخلات.'],
                    ['رقم الفاتورة', 'تلقائي في دفاترك. رقم فاتورة المورد نفسه يجب أن يكون في سجلاتك أيضًا، ليرتبط الاثنان في التدقيق.'],
                    ['تاريخ الفاتورة', 'التاريخ على فاتورة المورد. يقرر في أي فترة إقرار تقع ضريبة المدخلات.'],
                    ['تاريخ الاستحقاق', 'متى يتوقع المورد الدفع. يحرّك تخطيط مستحقاتك لا الضريبة.'],
                    ['تفضيل ضريبة الصنف', 'غير شامل إذا كانت أسعار المورد قبل الضريبة، وشامل إذا كانت إجماليات فاتورته تتضمنها أصلًا. اقرأ إجمالي فاتورة المورد واجعل الشاشة تطابقه حتى الهللة.'],
                    ['السطور', 'استخدم أسعار تكلفة الأصناف. الكميات والأسعار يجب أن تطابق ورق المورد تمامًا سطرًا بسطر.'],
                    ['السطر: الضريبة', 'الضريبة التي حمّلها المورد على ذلك السطر. إذا لم يحمّل المورد شيئًا اختر صفرية أو معفاة كما تُظهر فاتورته؛ لا تضف أبدًا ضريبة لم يحمّلها المورد.'],
                    ['مستوى الخصم', 'خصومات مستوى الصنف تعيش على السطور. مستوى المعاملة يأخذ نسبة واحدة من الفاتورة كلها.'],
                    ['نسبة خصم المعاملة', 'نسبة خصم الفاتورة كلها، تطبق قبل الضريبة أو بعدها حسب الخيار التالي، تمامًا كما تُظهر فاتورة المورد.'],
                    ['الخصم بعد الضريبة', 'علّم فقط إذا حسب المورد الخصم على الإجمالي الشامل للضريبة. علامة خاطئة هنا تحرّك ضريبة مدخلاتك بمبلغ صغير يصعب إيجاده.'],
                ],
                'pros' => [
                    'تُجمع ضريبة المدخلات تلقائيًا في خانات الإقرار الصحيحة.',
                    'أرصدة الموردين وتواريخ استحقاق الدفع تبقى دقيقة.',
                    'الفاتورة وقيدها وضريبتها إدخال واحد لا ثلاثة.',
                ],
                'cons' => [
                    'استرجاع ضريبة المدخلات يحتاج فاتورة ضريبية سليمة من المورد. فاتورة تُكتب من سند تسليم أو فاتورة شكلية لا تدعم الاسترجاع.',
                    'ضريبة المدخلات على مشتريات تُستخدم لمبيعات معفاة غير قابلة للاسترجاع. إذا خلط عملك مبيعات خاضعة ومعفاة وجب على المحاسب مراجعة الفواتير قبل الإقرار.',
                    'كتابة إجمالي المورد خطأ ولو بمبلغ صغير تجعل المطابقة البنكية تفشل لاحقًا بعيدًا عن الخطأ الحقيقي.',
                ],
                'tip' => 'أدخل الفواتير من فاتورة المورد نفسها، لا من الذاكرة ولا من صورة ملخص، وقارن إجمالي الفاتورة بإجمالي الورقة قبل الحفظ.',
            ],
        ],

        ];
    }
}
