# WayForPay Checkout for WooCommerce

Встановіть ZIP через меню «Плагіни». У WooCommerce → Налаштування → Платежі відкрийте WayForPay Checkout, введіть Merchant Account і Merchant Secret Key та увімкніть спосіб оплати. За потреби задайте домен, зареєстрований у WayForPay. Плагін має власні налаштування й не імпортує ключі інших модулів.

Підтримуються блок Checkout, шорткод [woocommerce_checkout] та HPOS. Ціни товарів містять податки та знижки. Доставка і додатні збори передаються окремими позиціями. Від’ємні збори розподіляються пропорційно. Для точного підсумку одну позицію можна розділити на дві з різницею в одну копійку. Суми розраховані на валюти з двома десятковими знаками. Використовується одноетапна оплата SALE.

Для роботи потрібен публічний HTTPS-сайт. Дозвольте POST на Service URL, вказаний у налаштуваннях, без кешування та перенаправлень. Повернення покупця на сторінку замовлення не підтверджує оплату. Статус змінюється після підписаного сповіщення WayForPay. Повні й часткові повернення доступні через кнопку повернення WayForPay у замовленні. Якщо результат невідомий, звірте суму в кабінеті WayForPay та виконайте перевірку статусу в замовленні перед повторною спробою. Для синхронізації зовнішніх повернень потрібна загальна сума refundAmount від CHECK_STATUS.

Перед запуском перевірте оплату та отримання сповіщення. Не використовуйте загальнодоступні тестові ключі для реальних замовлень. Під час переходу з іншого модуля врахуйте, що сповіщення за старими замовленнями надходять на адресу старого модуля.

## Test mode

Use the official demo merchant on local or staging sites only. Live credentials are stored separately. Each payment attempt keeps its mode. Start a new attempt for legacy demo orders.

## Logos

The logo setting controls both checkouts. WayForPay artwork comes from the original gateway. The other four images use installed WooCommerce assets.

## Logging

Enable diagnostic logging to see events in WooCommerce → Status → Logs → wfp-checkout. Logs contain event names and order IDs only.

## Payment checks

Use the order action “Check WayForPay payment” for a signed CHECK_STATUS request. Action Scheduler also checks unpaid attempts after 5, 20 and 50 minutes. Ensure WP-Cron or a queue runner is working.
