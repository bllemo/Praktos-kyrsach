<footer class="footer">
    <div class="footer-container">
        <div class="footer-left">
            <h2 class="footer-logo">GameVault</h2>
            <div class="social-icons">
                <a href="#"><img src="{{ asset('img/vk.svg') }}" alt="VK"></a>
                <a href="#"><img src="{{ asset('img/yandex.svg') }}" alt="Yandex"></a>
                <a href="#"><img src="{{ asset('img/rutube.svg') }}" alt="Rutube"></a>
            </div>
            <div class="payment-icons">
                <img src="{{ asset('img/sber.svg') }}" alt="МИР">
                <img src="{{ asset('img/sbp.svg') }}" alt="СБП">
                <img src="{{ asset('img/tbank.svg') }}" alt="ТБАНК">
            </div>
        </div>
        <div class="footer-nav">
            <h3>Навигация</h3>
            <ul>
                <li><a href="{{ route('catalog') }}">Каталог</a></li>
                <li><a href="{{ route('cart') }}">Корзина</a></li>
                <li><a href="{{ route('favorites') }}">Избранные</a></li>
                <li><a href="{{ route('profile') }}">Личный кабинет</a></li>
            </ul>
        </div>
        <div class="footer-customer">
            <h3>Покупателю</h3>
            <ul>
                <li><a href="{{ route('about') }}">О нас</a></li>
                <li><a href="#">Политика конфиденциальности</a></li>
                <li><a href="#">Пользовательское соглашение</a></li>
            </ul>
        </div>

        <div class="footer-contacts">
            <h3>Контакты</h3>
            <div class="contact-item">
                <img src="{{ asset('img/phone.svg') }}" class="contact-icons" alt="Телефон">
                <a href="tel:88000000000" class="contacts-link">
                    8-800-000-00-00
                </a>
            </div>
            <div class="contact-item">
                <img src="{{ asset('img/mail.svg') }}" class="contact-icons" alt="Почта">
                <a href="mailto:gamevault@mail.ru" class="contacts-link">
                    gamevault@mail.ru
                </a>
            </div>
            <div class="contact-item">
                <img src="{{ asset('img/map.svg') }}" class="contact-icons" alt="Карта">
                <p>г. Москва, пр-т Зевса, д.49</p>
            </div>
            <div class="work-hours">
            <h4>Часы работы</h4>
            <p>Пн-Пт: 8:00 - 22:00</p>
            <p>Сб - Вс: 10:00 - 20:00</p>
        </div>
        </div>
    </div>
    <div class="footer-bottom">
        <p>©2025 GameVault. Все права защищены.</p>
    </div>
</footer>
