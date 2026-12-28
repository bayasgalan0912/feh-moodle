# Background image by issue date (customcertelement_datedbgimage)

Гэрчилгээний арын зургийг (background) **гэрчилгээ анх олгосон огноогоор** (`customcert_issues.timecreated`) сонгож зурна.
Гэрчилгээ дахин татахад огноо нь өөрчлөгдөхгүй тул тухайн үеийн даргын гарын үсэг, албан тушаал үргэлж хадгалагдана.

## Суулгах
1. Код deploy хийсний дараа: Site administration → Notifications → Upgrade.

## Тохируулах (СЗХ-ны дарга солигдсон жишээ)
1. Дизайнер 3 background JPEG бэлдэнэ (одоогийнхтой ижил хэмжээ, 2250×3250):
   - `bg-jambaajamts.jpg` — САНХҮҮГИЙН ЗОХИЦУУЛАХ ХОРООНЫ АЖЛЫН АЛБАНЫ ДАРГА Т.ЖАМБААЖАМЦ (одоогийн зураг)
   - `bg-itgelsuren.jpg` — ...АЖЛЫН АЛБАНЫ ДАРГЫН АЛБАН ҮҮРГИЙГ ТҮР ОРЛОН ГҮЙЦЭТГЭГЧ Б.ИТГЭЛСҮРЭН
   - `bg-tsogtgerel.jpg` — ...АЖЛЫН АЛБАНЫ ДАРГЫН АЛБАН ҮҮРГИЙГ ТҮР ОРЛОН ГҮЙЦЭТГЭГЧ С.ЦОГТГЭРЭЛ
   Зургуудыг эхлээд Site administration → Plugins → Activity modules → Custom certificate → **Upload image** хэсэгт
   upload хийнэ. Ингэснээр element-ийн сонголтын жагсаалтад шууд гарч ирнэ.
   Гарын үсэг, тамгатай зургийг git-д commit хийхгүй.
2. Гэрчилгээний template-ийг засах → хуучин **Background image** element-ийг устгана.
3. **Background image by issue date** element нэмнэ, жагсаалтаас зургуудаа сонгоно:
   - Period 1: `bg-jambaajamts.jpg` (огноогүй — бусад бүх хугацаанаас өмнөх)
   - Period 2: `bg-itgelsuren.jpg`, Valid from = 2025-01-17
   - Period 3: `bg-tsogtgerel.jpg`, Valid from = 2025-06-09
4. Element-ийг жагсаалтын хамгийн эхэнд (sequence) байлгана — бусад текст түүний дээр зурагдана.

Preview болон drag & drop дэлгэц өнөөдрийн огноонд хүчинтэй зургийг харуулна.
