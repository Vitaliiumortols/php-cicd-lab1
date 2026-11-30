from __future__ import annotations

from pathlib import Path

from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_CELL_VERTICAL_ALIGNMENT, WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor


ROOT = Path(__file__).resolve().parents[1]
REPORT_DIR = ROOT / "report"
OUTPUT = REPORT_DIR / "Колоквіум_Варіант_18_Томенко.docx"
DIAGRAM = ROOT / "docs" / "diagrams" / "kolokvium-variant18-architecture.png"
EVIDENCE = ROOT / "docs" / "evidence" / "kolokvium"
GITHUB_URL = "https://github.com/Vitaliiumortols/php-cicd-lab1"


def set_run_font(run, name: str, size: float, bold: bool = False, color: str = "000000") -> None:
    run.font.name = name
    run._element.get_or_add_rPr().rFonts.set(qn("w:ascii"), name)
    run._element.get_or_add_rPr().rFonts.set(qn("w:hAnsi"), name)
    run._element.get_or_add_rPr().rFonts.set(qn("w:eastAsia"), name)
    run.font.size = Pt(size)
    run.font.bold = bold
    run.font.color.rgb = RGBColor.from_string(color)


def set_cell_shading(cell, fill: str) -> None:
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = tc_pr.find(qn("w:shd"))
    if shd is None:
        shd = OxmlElement("w:shd")
        tc_pr.append(shd)
    shd.set(qn("w:fill"), fill)


def set_cell_borders(cell, color: str = "D9D9D9", size: str = "6") -> None:
    tc_pr = cell._tc.get_or_add_tcPr()
    borders = tc_pr.first_child_found_in("w:tcBorders")
    if borders is None:
        borders = OxmlElement("w:tcBorders")
        tc_pr.append(borders)
    for edge in ("top", "left", "bottom", "right", "insideH", "insideV"):
        tag = f"w:{edge}"
        element = borders.find(qn(tag))
        if element is None:
            element = OxmlElement(tag)
            borders.append(element)
        element.set(qn("w:val"), "single")
        element.set(qn("w:sz"), size)
        element.set(qn("w:color"), color)


def set_repeat_table_header(row) -> None:
    tr_pr = row._tr.get_or_add_trPr()
    tbl_header = OxmlElement("w:tblHeader")
    tbl_header.set(qn("w:val"), "true")
    tr_pr.append(tbl_header)


def add_page_number(paragraph) -> None:
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = paragraph.add_run()
    begin = OxmlElement("w:fldChar")
    begin.set(qn("w:fldCharType"), "begin")
    instruction = OxmlElement("w:instrText")
    instruction.set(qn("xml:space"), "preserve")
    instruction.text = " PAGE "
    separate = OxmlElement("w:fldChar")
    separate.set(qn("w:fldCharType"), "separate")
    text = OxmlElement("w:t")
    text.text = "1"
    end = OxmlElement("w:fldChar")
    end.set(qn("w:fldCharType"), "end")
    for element in (begin, instruction, separate, text, end):
        run._r.append(element)
    set_run_font(run, "Times New Roman", 10)


def add_hyperlink(paragraph, text: str, url: str) -> None:
    part = paragraph.part
    rel_id = part.relate_to(url, "http://schemas.openxmlformats.org/officeDocument/2006/relationships/hyperlink", is_external=True)
    hyperlink = OxmlElement("w:hyperlink")
    hyperlink.set(qn("r:id"), rel_id)
    run = OxmlElement("w:r")
    props = OxmlElement("w:rPr")
    color = OxmlElement("w:color")
    color.set(qn("w:val"), "1155CC")
    underline = OxmlElement("w:u")
    underline.set(qn("w:val"), "single")
    props.extend((color, underline))
    run.append(props)
    text_element = OxmlElement("w:t")
    text_element.text = text
    run.append(text_element)
    hyperlink.append(run)
    paragraph._p.append(hyperlink)


def add_body(doc: Document, text: str, *, bold_lead: str | None = None) -> None:
    paragraph = doc.add_paragraph(style="Body Text")
    paragraph.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY
    paragraph.paragraph_format.first_line_indent = Inches(0.35)
    paragraph.paragraph_format.space_after = Pt(6)
    paragraph.paragraph_format.line_spacing = 1.2
    if bold_lead and text.startswith(bold_lead):
        set_run_font(paragraph.add_run(bold_lead), "Times New Roman", 12, bold=True)
        set_run_font(paragraph.add_run(text[len(bold_lead) :]), "Times New Roman", 12)
    else:
        set_run_font(paragraph.add_run(text), "Times New Roman", 12)


def add_bullet(doc: Document, text: str) -> None:
    paragraph = doc.add_paragraph(style="List Bullet")
    paragraph.paragraph_format.left_indent = Inches(0.35)
    paragraph.paragraph_format.space_after = Pt(3)
    set_run_font(paragraph.add_run(text), "Times New Roman", 12)


def add_heading(doc: Document, text: str, level: int = 1) -> None:
    paragraph = doc.add_paragraph(style=f"Heading {level}")
    paragraph.paragraph_format.keep_with_next = True
    paragraph.paragraph_format.space_before = Pt(14 if level == 1 else 10)
    paragraph.paragraph_format.space_after = Pt(6)
    set_run_font(paragraph.add_run(text), "Times New Roman", 16 if level == 1 else 13, bold=True)


def add_code(doc: Document, path: str, code: str, max_lines: int | None = None) -> None:
    caption = doc.add_paragraph()
    caption.paragraph_format.keep_with_next = True
    caption.paragraph_format.space_before = Pt(6)
    caption.paragraph_format.space_after = Pt(3)
    set_run_font(caption.add_run(f"Лістинг - {path}"), "Times New Roman", 10.5, bold=True)

    lines = code.rstrip().splitlines()
    if max_lines is not None and len(lines) > max_lines:
        lines = lines[:max_lines] + ["// ... решта коду без змін"]
    numbered = "\n".join(f"{index:>3}  {line}" for index, line in enumerate(lines, start=1))
    table = doc.add_table(rows=1, cols=1)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False
    cell = table.cell(0, 0)
    cell.width = Inches(6.55)
    cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
    set_cell_shading(cell, "F8FAFC")
    set_cell_borders(cell, "CBD5E1", "8")
    cell.margin_top = Inches(0.08)
    cell.margin_bottom = Inches(0.08)
    cell.margin_left = Inches(0.12)
    cell.margin_right = Inches(0.12)
    paragraph = cell.paragraphs[0]
    paragraph.paragraph_format.space_after = Pt(0)
    paragraph.paragraph_format.line_spacing = 1.0
    set_run_font(paragraph.add_run(numbered), "Courier New", 8.2, color="1F2937")
    doc.add_paragraph().paragraph_format.space_after = Pt(2)


def add_figure(doc: Document, image: Path, caption: str, width: float = 6.65) -> None:
    paragraph = doc.add_paragraph()
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    paragraph.paragraph_format.keep_with_next = True
    paragraph.add_run().add_picture(str(image), width=Inches(width))
    cap = doc.add_paragraph()
    cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
    cap.paragraph_format.space_after = Pt(8)
    set_run_font(cap.add_run(caption), "Times New Roman", 10.5)


def add_matrix(doc: Document, headers: list[str], rows: list[list[str]], widths: list[float]) -> None:
    table = doc.add_table(rows=1, cols=len(headers))
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False
    set_repeat_table_header(table.rows[0])
    for index, header in enumerate(headers):
        cell = table.rows[0].cells[index]
        cell.width = Inches(widths[index])
        set_cell_shading(cell, "1E3A5F")
        set_cell_borders(cell)
        cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
        paragraph = cell.paragraphs[0]
        paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
        set_run_font(paragraph.add_run(header), "Times New Roman", 10.5, bold=True, color="FFFFFF")
    for row_index, values in enumerate(rows):
        cells = table.add_row().cells
        for index, value in enumerate(values):
            cells[index].width = Inches(widths[index])
            set_cell_shading(cells[index], "F1F5F9" if row_index % 2 else "FFFFFF")
            set_cell_borders(cells[index])
            cells[index].vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
            paragraph = cells[index].paragraphs[0]
            paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER if index == 0 else WD_ALIGN_PARAGRAPH.LEFT
            set_run_font(paragraph.add_run(value), "Times New Roman", 10.5)
    doc.add_paragraph().paragraph_format.space_after = Pt(2)


def read(relative: str) -> str:
    return (ROOT / relative).read_text(encoding="utf-8")


def build() -> None:
    REPORT_DIR.mkdir(parents=True, exist_ok=True)
    doc = Document()
    section = doc.sections[0]
    section.page_width = Inches(8.5)
    section.page_height = Inches(11)
    section.top_margin = Inches(0.78)
    section.bottom_margin = Inches(0.72)
    section.left_margin = Inches(0.92)
    section.right_margin = Inches(0.72)
    section.different_first_page_header_footer = True
    add_page_number(section.footer.paragraphs[0])

    styles = doc.styles
    styles["Normal"].font.name = "Times New Roman"
    styles["Normal"]._element.rPr.rFonts.set(qn("w:ascii"), "Times New Roman")
    styles["Normal"]._element.rPr.rFonts.set(qn("w:hAnsi"), "Times New Roman")
    styles["Normal"].font.size = Pt(12)
    for name in ("Title", "Heading 1", "Heading 2"):
        styles[name].font.color.rgb = RGBColor(0, 0, 0)

    # Cover page
    paragraph = doc.add_paragraph()
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    paragraph.paragraph_format.space_after = Pt(54)
    set_run_font(paragraph.add_run("ЗВІТ ДО КОЛОКВІУМУ"), "Times New Roman", 18, bold=True)
    paragraph = doc.add_paragraph()
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    set_run_font(paragraph.add_run("з дисципліни «Веб-програмування»"), "Times New Roman", 14)
    paragraph = doc.add_paragraph()
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    paragraph.paragraph_format.space_before = Pt(24)
    set_run_font(paragraph.add_run("Архітектурний аудит та оптимізація\nвебзастосунку на базі PHP та Laravel"), "Times New Roman", 17, bold=True)
    paragraph = doc.add_paragraph()
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    paragraph.paragraph_format.space_before = Pt(20)
    set_run_font(paragraph.add_run("Варіант №18"), "Times New Roman", 15, bold=True)

    paragraph = doc.add_paragraph()
    paragraph.paragraph_format.space_before = Pt(80)
    paragraph.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    set_run_font(paragraph.add_run("Виконав:\nстудент групи КН-42\nТоменко Віталій Ігорович"), "Times New Roman", 13)
    paragraph = doc.add_paragraph()
    paragraph.paragraph_format.space_before = Pt(20)
    paragraph.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    set_run_font(paragraph.add_run("GitHub-репозиторій:\n"), "Times New Roman", 12, bold=True)
    add_hyperlink(paragraph, GITHUB_URL, GITHUB_URL)
    paragraph = doc.add_paragraph()
    paragraph.alignment = WD_ALIGN_PARAGRAPH.CENTER
    paragraph.paragraph_format.space_before = Pt(85)
    set_run_font(paragraph.add_run("2026"), "Times New Roman", 12)
    doc.add_page_break()

    add_heading(doc, "1 Мета роботи та характеристика предметної галузі")
    add_body(doc, "Мета роботи - виконати архітектурний аудит застосунку iPhoneHub, винести передачу даних і бізнес-операції з контролерів у типізований прикладний шар, забезпечити атомарність операцій з товарами та тегами, підключити моніторинг винятків і перевірити придатність маршрутів до production-кешування.")
    add_body(doc, "iPhoneHub є інформаційною системою інтернет-магазину iPhone. Гості переглядають каталог і реєструються; покупці працюють із кошиком та замовленнями; менеджери керують товарами; адміністратори мають повний доступ до довідників, користувачів, замовлень і доставок.")
    add_matrix(
        doc,
        ["Сутність", "Призначення", "Ключові зв'язки"],
        [
            ["User", "Обліковий запис і роль користувача", "1:1 Cart, 1:M Order, 1:M Product"],
            ["Product", "Товар каталогу, ціна та залишок", "M:1 Category, M:M Tag, M:1 User"],
            ["Category", "Групування товарів", "1:M Product"],
            ["Tag", "Ознаки товару", "M:M Product через product_tag"],
            ["Order", "Замовлення зі знімком ціни", "M:1 User, 1:M OrderItem, 1:1 Shipment"],
            ["Shipment", "Дані доставки", "1:1 Order"],
        ],
        [1.1, 2.65, 2.8],
    )
    add_matrix(
        doc,
        ["Роль", "Основні прецеденти"],
        [
            ["Гість", "Перегляд каталогу, реєстрація, вхід"],
            ["Покупець", "Перегляд каталогу, кошик, оформлення замовлення"],
            ["Менеджер", "Створення та редагування товарів"],
            ["Адміністратор", "Повний CRUD, довідники, користувачі, замовлення, доставки"],
        ],
        [1.35, 5.2],
    )

    add_heading(doc, "2 Відповіді на питання варіанта")
    add_heading(doc, "2.1 Типізована передача даних DTO замість масивів", 2)
    add_body(doc, "Передавання Illuminate\\Http\\Request безпосередньо до сервісу зв'язує бізнес-логіку з HTTP, ускладнює Unit-тести та дозволяє сервісу читати неперевірені поля. Асоціативний масив також не фіксує типи і склад даних. ProductData є final readonly DTO: його контракт видно із сигнатури конструктора, значення не можна змінити після створення, а сервіс не залежить від Laravel Request.")
    add_code(doc, "app/Data/ProductData.php", read("app/Data/ProductData.php"))
    add_body(doc, "Web- і API-контролери виконують авторизацію та валідацію, створюють ProductData і передають його одному ProductService. Таким чином HTTP-рівень відповідає лише за протокол, а сервіс отримує вже нормалізовані типізовані дані.")
    controller_excerpt = """public function store(Request $request): RedirectResponse|JsonResponse
{
    $this->authorize('create', Product::class);

    $data = ProductData::fromValidated(
        $this->validated($request),
        $request->boolean('active'),
    );
    $product = $this->products->create($data, $request->user());

    return redirect()->route('catalog.index')
        ->with('success', 'Товар успішно створено.');
}"""
    add_code(doc, "app/Http/Controllers/ProductController.php (фрагмент)", controller_excerpt)

    add_heading(doc, "2.2 Транзакційність та цілісність даних", 2)
    add_body(doc, "Створення або оновлення Product і синхронізація зв'язку M:M з Tag утворюють одну бізнес-операцію. Без транзакції Product може зберегтися, а вставлення рядків у product_tag - завершитися помилкою. DB::transaction() гарантує принцип all-or-nothing: виняток під час sync() відкочує також зміни основної таблиці.")
    add_code(doc, "app/Services/ProductService.php", read("app/Services/ProductService.php"))
    add_body(doc, "Метод sync() порівнює переданий набір ідентифікаторів із поточними рядками проміжної таблиці: додає нові зв'язки, зберігає спільні та видаляє відсутні. Feature-тест навмисно передає неіснуючий tag_id і підтверджує, що через обмеження зовнішнього ключа товар не залишається в БД.")
    add_code(doc, "tests/Feature/ProductServiceTest.php", read("tests/Feature/ProductServiceTest.php"))

    add_heading(doc, "2.3 Спостережуваність і трекінг помилок у Sentry", 2)
    add_body(doc, "Production-логи на одному сервері не дають централізованого групування винятків, контексту релізу, частоти, stack trace і сповіщень. Sentry доповнює журнали: групує однакові події, додає breadcrumbs та контекст HTTP-запиту і дає змогу пов'язувати проблему з релізом.")
    add_code(doc, "bootstrap/app.php", read("bootstrap/app.php"))
    sentry_excerpt = """'dsn' => env('APP_ENV') === 'testing'
    ? null
    : env('SENTRY_LARAVEL_DSN', env('SENTRY_DSN')),

'traces_sample_rate' => env('SENTRY_TRACES_SAMPLE_RATE') === null
    ? null
    : (float) env('SENTRY_TRACES_SAMPLE_RATE'),"""
    add_code(doc, "config/sentry.php (фрагмент)", sentry_excerpt)
    add_body(doc, "У phpunit.xml значення SENTRY_LARAVEL_DSN примусово порожнє, а APP_ENV дорівнює testing. Це запобігає потраплянню штучних тестових винятків до production-проєкту Sentry і не витрачає квоту подій. Для реальної фіксації події достатньо в локальному .env задати публічний DSN конкретного Sentry-проєкту та виконати php artisan sentry:test. Секретні ключі до репозиторію не додаються.")
    add_code(doc, "tests/Feature/SentryConfigurationTest.php", read("tests/Feature/SentryConfigurationTest.php"))

    add_heading(doc, "2.4 Серіалізація даних у REST API через JsonResource", 2)
    add_body(doc, "Пряма видача моделі Eloquent робить зовнішній контракт залежним від структури таблиці та може випадково розкрити службові поля, pivot-дані або нові атрибути після міграції. ProductResource явно задає контракт, перетворює price_kop у price, умовно додає завантажені зв'язки та не видає сирі user_id, price_kop і pivot.")
    add_code(doc, "app/Http/Resources/ProductResource.php", read("app/Http/Resources/ProductResource.php"))
    add_body(doc, "Feature-тест перевіряє структуру ресурсу та відсутність data.price_kop, data.user_id, data.password і data.tags.0.pivot. Це захищає API від випадкової зміни контракту.")

    doc.add_page_break()
    add_heading(doc, "3 Візуальний архітектурний аудит")
    add_body(doc, "Для автоматичної інвентаризації класів встановлено dev-пакет andyabih/laravel-to-uml, опубліковано config/laravel-to-uml.php і зареєстровано маршрут /uml. Згенерований граф збережено окремим PNG. Для читабельного аналізу сформовано сфокусовану UML-діаграму ключового ланцюжка варіанта.")
    add_figure(doc, DIAGRAM, "Рисунок 1 - UML-діаграма класів архітектурного ланцюжка iPhoneHub", 6.75)
    add_body(doc, "Граф відповідає PSR-4: простір імен App\\Data відображається в app/Data, App\\Services - в app/Services, контролери - в app/Http/Controllers. Web- і API-контролери залежать від ProductService через constructor injection. Вони не звертаються до DB::transaction() або sync() напряму. ProductService приймає ProductData, змінює Product та його зв'язок M:M із Tag. ProductResource формує зовнішнє представлення моделі, а ProductPolicy централізує авторизацію.")
    add_body(doc, "Ознак товстого контролера в операціях створення та оновлення товару після рефакторингу немає: контролер залишає за собою authorize, validate, перетворення DTO і формування HTTP-відповіді. Бізнес-операція та транзакція локалізовані в сервісі.")

    add_heading(doc, "4 Аудит маршрутизації та кешування")
    add_body(doc, "Маршрути розділено за каналами: web.php використовує сесійну автентифікацію і Blade, api.php має префікс /api/v1 та token-автентифікацію Sanctum. Публічні GET-маршрути каталогу не мають auth; операції зміни товару проходять auth:sanctum і active, а адміністративні ресурси додатково захищені middleware admin.")
    add_code(doc, "routes/web.php", read("routes/web.php"))
    add_code(doc, "routes/api.php", read("routes/api.php"))
    add_figure(doc, EVIDENCE / "02-product-routes.png", "Рисунок 2 - Маршрути Product API та призначені middleware", 6.65)
    add_body(doc, "Route Model Binding використовується через параметр {product} і тип Product у сигнатурах методів контролера. Laravel виконує SubstituteBindings та повертає 404, якщо запис не знайдено. Авторизація Policy виконується вже для знайденої моделі.")
    add_body(doc, "Початкові Closure-маршрути головної сторінки та health-check замінено на HomeController і HealthController. Після цього карта маршрутів серіалізується без помилок. Кеш компілює визначення маршрутів у bootstrap/cache/routes-v7.php та скорочує роботу під час кожного production-запиту. Після локальної перевірки кеш очищено командою route:clear.")
    add_figure(doc, EVIDENCE / "03-route-cache-success.png", "Рисунок 3 - Успішна серіалізація маршрутів для production", 6.65)
    add_body(doc, "Повний результат php artisan route:list --except-vendor -v містить 102 маршрути та збережений у docs/evidence/kolokvium/route-list.txt. Він підтверджує відсутність неявних Closure action у прикладних маршрутах і коректне призначення middleware.")

    add_heading(doc, "5 Перевірка якості")
    add_body(doc, "Автоматизована перевірка охоплює DTO, атомарне створення Product із тегами, rollback при помилці зовнішнього ключа, політики доступу, Web/API-контракти, JsonResource, маршрути та вимкнення Sentry у testing. Усі 59 тестів і 238 тверджень виконано успішно.")
    add_figure(doc, EVIDENCE / "01-tests-success.png", "Рисунок 4 - Результат повного запуску автоматизованих тестів", 6.65)
    add_body(doc, "Стиль PHP-коду перевірено Laravel Pint за стандартом PSR-12. Перевірка завершилася результатом passed.")
    add_figure(doc, EVIDENCE / "04-pint-success.png", "Рисунок 5 - Результат перевірки Laravel Pint", 6.65)

    add_heading(doc, "6 Загальні висновки")
    add_body(doc, "Після аудиту контролери товарів стали тоншими, а однакова бізнес-операція використовується Web- та API-каналами через ProductService. Readonly DTO зробив вхідний контракт явним і незалежним від HTTP. DB::transaction() разом із sync() забезпечує атомарність Product і проміжної таблиці product_tag. ProductResource стабілізує REST-контракт і приховує службові поля.")
    add_body(doc, "Sentry підключено до централізованого обробника винятків, але тестове середовище гарантовано не надсилає події. Маршрути очищено від Closure action, route:cache проходить успішно, а middleware і Route Model Binding залишаються видимими у route:list. Результат підтверджено 59 тестами та перевіркою PSR-12.")

    add_heading(doc, "Додаток А Основні артефакти")
    add_bullet(doc, "app/Data/ProductData.php - типізований readonly DTO.")
    add_bullet(doc, "app/Services/ProductService.php - транзакційний сервіс create/update та sync тегів.")
    add_bullet(doc, "app/Http/Resources/ProductResource.php - стабільний JSON-контракт.")
    add_bullet(doc, "bootstrap/app.php і config/sentry.php - інтеграція Sentry.")
    add_bullet(doc, "docs/diagrams/kolokvium-variant18-architecture.svg - редагована UML-діаграма.")
    add_bullet(doc, "docs/diagrams/kolokvium-uml-generated.png - автоматично згенерований граф пакета Laravel to UML.")
    add_bullet(doc, "docs/evidence/kolokvium/route-list.txt - повний список маршрутів із middleware.")

    doc.core_properties.title = "Колоквіум варіант 18 архітектурний аудит iPhoneHub"
    doc.core_properties.subject = "PHP Laravel DTO Service Layer Transactions Sentry JsonResource"
    doc.core_properties.author = "Томенко Віталій Ігорович"
    doc.core_properties.keywords = "PHP, Laravel, UML, DTO, Sentry, JsonResource, route cache"
    doc.save(OUTPUT)


if __name__ == "__main__":
    build()
