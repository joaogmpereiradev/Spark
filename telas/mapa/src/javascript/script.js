const SPARK_BASE_URL = window.location.pathname.replace(/telas\/mapa\/.*$/, '');
const currentUserId = Number(document.body.dataset.userId || 0);

function escapeHtml(valor) {
    return String(valor == null ? '' : valor)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

const PARK_AMENITIES_DATA = [
    { icon: 'src/assets/icon_bebedouro.svg', label: 'Bebedouro', type: 'amenity', color: '#41E189', isSelected: false },
    { icon: 'src/assets/icon_banheiro.svg', label: 'Banheiro', type: 'amenity', color: '#4169E1', isSelected: false },
    { icon: 'src/assets/icon_pista_skate.svg', label: 'Pista de Skate', type: 'amenity', color: '#E141AC', isSelected: false },
    { icon: 'src/assets/icon_quadra_volei.svg', label: 'Quadra de Vôlei', type: 'amenity', color: '#8CE141', isSelected: false },
    { icon: 'src/assets/icon_quadra_futebol.svg', label: 'Quadra de Futebol', type: 'amenity', color: '#212121', isSelected: false },
    { icon: 'src/assets/icon_quadra_basquete.svg', label: 'Quadra de Basquete', type: 'amenity', color: '#FF7043', isSelected: false },
    { icon: 'src/assets/icon_bicicleta.svg', label: 'Bicicleta', type: 'amenity', color: '#FFC107', isSelected: false },
    { icon: 'src/assets/icon_pedalinho.svg', label: 'Pedalinho', type: 'amenity', color: '#673AB7', isSelected: false },
    { icon: 'src/assets/icon_museu.svg', label: 'Museu', type: 'amenity', color: '#E1418E', isSelected: false },
    { icon: 'src/assets/icon_quiosque.svg', label: 'Quiosque', type: 'amenity', color: '#FFEB3B', isSelected: false },
    { icon: 'src/assets/icon_lago.svg', label: 'Lago', type: 'amenity', color: '#41E1D9', isSelected: false },
    { icon: 'src/assets/icon_churrasqueira.svg', label: 'Churrasqueira', type: 'amenity', color: '#D32F2F', isSelected: false },
    { icon: 'src/assets/icon_adicionar.svg', label: 'Adicionar sugestão', type: 'action', color: '#3A8517' }
];

let parkAmenitiesState = PARK_AMENITIES_DATA.map((item) => ({ ...item }));
let map;
let markers = [];
let autocomplete;
let placesService;
let detailsContainer = document.getElementById('park-details');

let currentParkLocation = '';
let currentParkName = '';
let currentParkPlaceId = '';
let currentParkPostalCode = '';
let currentParkFavoriteLoggedIn = false;
let currentParkFavorite = false;
let parkAmenityCounts = {};

let isDragging = false;
let startY = 0;
let initialTranslateY = 0;
let wasDragged = false;
let dragEventsBound = false;
let clickToCloseBound = false;
const DRAG_THRESHOLD = 5;

const PLACEHOLDER_AVATAR_URL = `${SPARK_BASE_URL}uploads/avatars/default_avatar.jpg`;
const PARK_AMENITIES_URL = `${SPARK_BASE_URL}telas/mapa/src/javascript/park_amenities.php`;
const SAVE_EVENT_URL = `${SPARK_BASE_URL}telas/mapa/src/javascript/salvar_evento_mapa.php`;
const PARK_REVIEWS_URL = `${SPARK_BASE_URL}telas/mapa/src/javascript/park_reviews.php`;
const FAVORITES_API_URL = `${SPARK_BASE_URL}telas/favoritos/api.php`;

function sparkCsrfHeaders() {
    if (typeof window.sparkCsrfToken !== 'function') {
        return Promise.resolve({});
    }

    return window.sparkCsrfToken().then(function (token) {
        return token ? { 'X-CSRF-Token': token } : {};
    });
}

function isSafeHttpUrl(value) {
    try {
        const parsed = new URL(value);
        return parsed.protocol === 'http:' || parsed.protocol === 'https:';
    } catch (error) {
        return false;
    }
}

function createElementFromHtml(html) {
    const template = document.createElement('template');
    template.innerHTML = html.trim();
    return template.content.firstElementChild;
}

function openAddReviewModal() {
    if (!currentParkPlaceId || !currentParkName) {
        alert('Erro: Parque não carregado.');
        return;
    }

    const modal = document.createElement('div');
    modal.id = 'add-review-modal';
    modal.className = 'map-modal-overlay map-modal-overlay--review';

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            modal.remove();
        }
    });

    const starsHtml = [1, 2, 3, 4, 5]
        .map((n) => `<i class="fa-regular fa-star review-rating-star" data-rating="${n}"></i>`)
        .join('');

    modal.innerHTML = `
    <div class="map-modal-card map-modal-card--review">
        <h2 class="map-modal-title map-modal-title--review">Avaliar ${escapeHtml(currentParkName)}</h2>

        <div class="map-review-section map-review-rating">
            <p class="map-review-caption">Sua avaliação:</p>
            <div id="review-stars">
                ${starsHtml}
            </div>
            <input type="hidden" id="review-rating" value="0">
        </div>

        <div class="map-review-section">
            <label for="review-text" class="map-review-label">Conte sua experiência:</label>
            <textarea id="review-text" placeholder="O que você achou do parque?" rows="4" class="map-review-textarea"></textarea>
        </div>

        <button type="button" id="submit-review-button" class="map-review-submit">
            Enviar Avaliação
        </button>

        <button type="button" id="cancel-review-button" class="map-review-cancel">
            Cancelar
        </button>
    </div>
    `;

    document.body.appendChild(modal);

    const starsContainer = document.getElementById('review-stars');
    const stars = starsContainer.querySelectorAll('.fa-star');
    const ratingInput = document.getElementById('review-rating');

    function paintStars(rating) {
        stars.forEach((star, index) => {
            const active = index < rating;
            star.classList.toggle('fa-solid', active);
            star.classList.toggle('fa-regular', !active);
        });
    }

    stars.forEach((star) => {
        const rating = parseInt(star.dataset.rating, 10);

        star.addEventListener('mouseenter', () => paintStars(rating));
        star.addEventListener('click', () => {
            ratingInput.value = String(rating);
            paintStars(rating);
        });
    });

    starsContainer.addEventListener('mouseleave', () => {
        paintStars(parseInt(ratingInput.value, 10) || 0);
    });

    document.getElementById('submit-review-button').addEventListener('click', handleSubmitReview);
    document.getElementById('cancel-review-button').addEventListener('click', () => modal.remove());
}

function handleSubmitReview() {
    const rating = parseInt(document.getElementById('review-rating').value, 10);
    const reviewText = document.getElementById('review-text').value.trim();
    const placeId = currentParkPlaceId;

    if (rating === 0) {
        alert('Por favor, selecione uma classificação de estrelas.');
        return;
    }

    if (reviewText.length < 10) {
        alert('Por favor, escreva uma avaliação com pelo menos 10 caracteres.');
        return;
    }

    const formData = new FormData();
    formData.append('place_id', placeId);
    formData.append('rating', String(rating));
    formData.append('review_text', reviewText);
    formData.append('park_name', currentParkName);
    formData.append('park_address', currentParkLocation);
    formData.append('park_cep', currentParkPostalCode || '');

    sparkCsrfHeaders()
        .then(function (headers) {
            return fetch(PARK_REVIEWS_URL, {
                method: 'POST',
                body: formData,
                headers: headers
            });
        })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                alert('Avaliação enviada com sucesso!');
                const modal = document.getElementById('add-review-modal');
                if (modal) modal.remove();
                showDetailsPane(placeId, currentParkName);
            } else {
                alert('Erro ao enviar avaliação: ' + (data.message || 'Erro desconhecido.'));
            }
        })
        .catch(() => {
            alert('Erro ao enviar avaliação. Verifique sua conexão.');
        });
}

function closeCreateEventScreen() {
    const modal = document.getElementById('create-event-modal');
    if (modal) {
        modal.remove();
    }
}

function handleSaveEvent() {
    const eventTitle = document.getElementById('event-title').value;
    const eventDescription = document.getElementById('event-description').value;
    const eventLocation = document.getElementById('event-location').value;
    const eventDate = document.getElementById('event-date').value;
    const parkName = currentParkName;

    if (!eventTitle || !eventDate || !parkName || !eventDescription) {
        alert('Por favor, preencha o nome, a descrição, a data/hora do evento e certifique-se de que o parque foi carregado corretamente.');
        return;
    }

    const formData = new FormData();
    formData.append('event_title', eventTitle);
    formData.append('event_description', eventDescription);
    formData.append('event_date', eventDate);
    formData.append('event_location', eventLocation);
    formData.append('park_name', parkName);
    formData.append('park_cep', currentParkPostalCode || '');

    sparkCsrfHeaders()
        .then(function (headers) {
            return fetch(SAVE_EVENT_URL, {
                method: 'POST',
                body: formData,
                headers: headers
            });
        })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                closeCreateEventScreen();
                window.location.href = `${SPARK_BASE_URL}telas/atividades/atividades.php?aba=meus-eventos`;
            } else {
                alert('Erro ao salvar o evento: ' + data.message);
            }
        })
        .catch(() => {
            alert('Erro ao salvar o evento. Verifique sua conexão.');
            closeCreateEventScreen();
        });
}

function openCreateEventScreen() {
    if (!currentParkName || !currentParkLocation) {
        alert('Erro: Não foi possível obter o local do parque para criar o evento.');
        return;
    }

    const modal = document.createElement('div');
    modal.id = 'create-event-modal';
    modal.className = 'map-modal-overlay map-modal-overlay--event';

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeCreateEventScreen();
        }
    });

    modal.innerHTML = `
    <div class="map-modal-card map-modal-card--event">
        <h2 class="map-modal-title map-modal-title--event">Criar Novo Evento em ${escapeHtml(currentParkName)}</h2>
        <div class="map-event-field">
            <label for="event-title" class="map-event-label">Nome do Evento:</label>
            <input type="text" id="event-title" placeholder="Piquenique de Primavera" class="map-event-input">
        </div>
        <div class="map-event-field">
            <label for="event-description" class="map-event-label">Descrição:</label>
            <textarea id="event-description" placeholder="O que vocês vão fazer neste evento?" rows="3" class="map-event-input map-event-textarea"></textarea>
        </div>
        <div class="map-event-field">
            <label for="event-location" class="map-event-label">Localização:</label>
            <input type="text" id="event-location" value="${escapeHtml(currentParkLocation)}" readonly class="map-event-input map-event-input--readonly">
        </div>
        <div class="map-event-field map-event-field--last">
            <label for="event-date" class="map-event-label">Data e Hora:</label>
            <input type="datetime-local" id="event-date" class="map-event-input">
        </div>
        <button type="button" id="save-event-button" class="map-event-save">Salvar Evento</button>
        <button type="button" id="close-create-event-button" class="close-modal-button map-event-close">Fechar</button>
    </div>
    `;

    document.body.appendChild(modal);

    document.getElementById('save-event-button').addEventListener('click', handleSaveEvent);
    document.getElementById('close-create-event-button').addEventListener('click', closeCreateEventScreen);
}

function toggleAmenitySelection(label) {
    const index = parkAmenitiesState.findIndex((item) => item.label === label);
    if (index === -1) return;

    parkAmenitiesState[index].isSelected = !parkAmenitiesState[index].isSelected;
    if (document.getElementById('full-amenities-modal')) {
        openAllAmenitiesSelectionScreen(true);
    }
}

function openAllAmenitiesSelectionScreen(isRedrawing = false) {
    if (!currentParkName) {
        alert('Erro: Parque não carregado.');
        return;
    }

    const modalId = 'full-amenities-modal';
    let modal = document.getElementById(modalId);

    if (isRedrawing && !modal) {
        return;
    }

    const amenitiesList = parkAmenitiesState.filter((item) => item.type === 'amenity');
    const allAmenitiesHtml = amenitiesList.map((item) => {
        const isSelected = item.isSelected;
        return `
        <button type="button" class="full-amenity-item${isSelected ? ' is-selected' : ''}" data-amenity-label="${escapeHtml(item.label)}" style="--amenity-color: ${item.color};">
            <div class="full-amenity-icon-wrapper">
                <img src="${escapeHtml(item.icon)}" alt="" class="full-amenity-icon" />
            </div>
            <p class="full-amenity-label">${escapeHtml(item.label)}</p>
        </button>
        `;
    }).join('');

    if (!isRedrawing) {
        modal = document.createElement('div');
        modal.id = modalId;
        modal.className = 'map-modal-overlay map-modal-overlay--amenities';

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                modal.remove();
                return;
            }

            const item = event.target.closest('[data-amenity-label]');
            if (item) {
                toggleAmenitySelection(item.dataset.amenityLabel);
                return;
            }

            if (event.target.closest('.full-amenities-save-button')) {
                handleSaveAmenities();
                return;
            }

            if (event.target.closest('.full-amenities-close-button')) {
                modal.remove();
            }
        });

        document.body.appendChild(modal);
    }

    modal.innerHTML = `
    <div class="full-amenities-content-wrapper">
        <h2 class="full-amenities-header">Nesse parque tem</h2>

        <div class="full-amenities-grid">
            ${allAmenitiesHtml}
        </div>

        <button type="button" class="full-amenities-save-button">
            Salvar Seleção
        </button>
        <button type="button" class="full-amenities-close-button">
            Fechar
        </button>
    </div>
    `;
}

function initMap() {
    const fallbackLocal = { lat: -23.5505, lng: -46.6333 };
    const mapElement = document.getElementById('map');
    if (!mapElement || typeof google === 'undefined') return;

    map = new google.maps.Map(mapElement, {
        center: fallbackLocal,
        zoom: 13
    });

    detailsContainer = document.getElementById('park-details');
    setupDragEvents();
    setupClickToClose();

    placesService = new google.maps.places.PlacesService(map);

    const input = document.getElementById('pac-input');
    if (input && google.maps.places) {
        autocomplete = new google.maps.places.Autocomplete(input, {
            fields: ['name', 'geometry', 'types', 'formatted_address', 'place_id']
        });
        autocomplete.bindTo('bounds', map);

        autocomplete.addListener('place_changed', () => {
            const place = autocomplete.getPlace();
            if (!place.geometry || !place.geometry.location) {
                alert('Selecione uma opção.');
                return;
            }

            clearMarkers();
            hideDetailsPane();

            if (place.types && place.types.includes('park')) {
                addMarker(place.geometry.location, place.name, place.place_id);
                map.setCenter(place.geometry.location);
                map.setZoom(15);
            } else {
                buscarParquesProximos(place.geometry.location);
            }
        });
    }

    const linkedPlaceId = new URLSearchParams(window.location.search).get('place_id');
    if (linkedPlaceId) {
        showDetailsPane(linkedPlaceId, '');
    }

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const userPos = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                map.setCenter(userPos);
                addMarkerUser(userPos, 'Você está aqui!');
                buscarParquesProximos(userPos);
            },
            () => {
                buscarParquesProximos(fallbackLocal);
            }
        );
    } else {
        buscarParquesProximos(fallbackLocal);
    }
}

function buscarParquesProximos(localizacao) {
    if (!placesService) return;

    const radiusInput = document.getElementById('radiusInput');
    const raio = (radiusInput ? Number(radiusInput.value) : 5) * 1000;
    const request = {
        location: localizacao,
        radius: raio,
        type: 'park'
    };

    placesService.nearbySearch(request, (results, status) => {
        if (status === google.maps.places.PlacesServiceStatus.OK && results.length) {
            const bounds = new google.maps.LatLngBounds();
            results.forEach((result) => {
                addMarker(result.geometry.location, result.name, result.place_id);
                bounds.extend(result.geometry.location);
            });
            map.fitBounds(bounds);
        } else {
            alert('Nenhum parque encontrado nessa região.');
        }
    });
}

function addMarker(position, title, placeId) {
    const marker = new google.maps.Marker({
        map,
        position,
        title,
        icon: {
            url: 'src/assets/pin_verde.png',
            scaledSize: new google.maps.Size(20, 30)
        }
    });

    if (placeId) {
        marker.addListener('click', () => {
            showDetailsPane(placeId, title);
        });
    }

    markers.push(marker);
}

function hideDetailsPane() {
    if (!detailsContainer) return;

    if (!detailsContainer.classList.contains('is-hidden')) {
        detailsContainer.style.transition = 'transform 0.3s ease-in';
        detailsContainer.style.transform = 'translateY(100%)';

        setTimeout(() => {
            detailsContainer.classList.add('is-hidden');
            detailsContainer.style.transform = 'translateY(0)';
            detailsContainer.style.transition = 'none';
        }, 300);
    }
}

function setupDragEvents() {
    if (!detailsContainer || dragEventsBound) return;
    dragEventsBound = true;

    detailsContainer.addEventListener('mousedown', startDrag);
    detailsContainer.addEventListener('touchstart', startDrag);
    document.addEventListener('mousemove', drag);
    document.addEventListener('touchmove', drag);
    document.addEventListener('mouseup', endDrag);
    document.addEventListener('touchend', endDrag);
}

function getTranslateY(element) {
    const transform = window.getComputedStyle(element).getPropertyValue('transform');
    const match = transform.match(/matrix\(1, 0, 0, 1, 0, (.*)\)/);
    return match ? parseFloat(match[1]) : 0;
}

function startDrag(event) {
    if (!detailsContainer) return;

    const initialY = event.type.startsWith('touch') ? event.touches[0].clientY : event.clientY;

    if (detailsContainer.scrollHeight > detailsContainer.clientHeight && detailsContainer.scrollTop > 0) {
        return;
    }

    isDragging = true;
    wasDragged = false;
    startY = initialY;

    detailsContainer.style.transition = 'none';
    detailsContainer.style.cursor = 'grabbing';
    initialTranslateY = getTranslateY(detailsContainer);
}

function drag(event) {
    if (!isDragging || !detailsContainer) return;

    const currentY = event.type.startsWith('touch') ? event.touches[0].clientY : event.clientY;
    let diffY = currentY - startY;

    if (detailsContainer.scrollTop > 0 && diffY < 0) {
        isDragging = false;
        return;
    }

    event.preventDefault();

    if (Math.abs(currentY - startY) > DRAG_THRESHOLD) {
        wasDragged = true;
    }

    if (diffY < 0) {
        diffY = 0;
    }

    detailsContainer.style.transform = `translateY(${initialTranslateY + diffY}px)`;
}

function endDrag() {
    if (!isDragging || !detailsContainer) return;

    isDragging = false;
    detailsContainer.style.transition = 'transform 0.3s ease-out';
    detailsContainer.style.cursor = 'grab';

    const finalTranslateY = getTranslateY(detailsContainer);
    const threshold = detailsContainer.offsetHeight * 0.25;

    if (finalTranslateY > threshold) {
        hideDetailsPane();
    } else {
        detailsContainer.style.transform = 'translateY(0)';
    }
}

function setupClickToClose() {
    if (!detailsContainer || clickToCloseBound) return;
    clickToCloseBound = true;

    document.addEventListener('click', (event) => {
        if (wasDragged) {
            wasDragged = false;
            return;
        }

        const isPaneHidden = detailsContainer.classList.contains('is-hidden');
        const isClickInsidePane = detailsContainer.contains(event.target);
        const isClickOnMarker = event.target.tagName === 'IMG' && event.target.src.includes('pin_verde.png') && isPaneHidden;
        const isClickOnExpandButton = event.target.closest('.expand-hours-button');
        const hasOpenModal = document.getElementById('full-amenities-modal') || document.getElementById('create-event-modal');

        if (!isPaneHidden && !isClickInsidePane && !isClickOnMarker && !isClickOnExpandButton && !hasOpenModal) {
            hideDetailsPane();
        }
    });
}

function getTodayAndAllHours(weekdayText) {
    if (!weekdayText || weekdayText.length === 0) {
        return { todayHours: 'Horário não disponível', allHoursHtml: 'Nenhum horário disponível.' };
    }

    const todayIndex = new Date().getDay();
    const weekDays = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
    const todayName = weekDays[todayIndex];

    let todayHours = 'Não disponível';
    let foundToday = false;

    const allHoursHtml = weekdayText.map((line) => {
        const safeLine = escapeHtml(line);
        if (line.startsWith(todayName)) {
            todayHours = line.replace(`${todayName}: `, '').trim();
            foundToday = true;
            return `<p class="current-day">${safeLine}</p>`;
        }
        return `<p>${safeLine}</p>`;
    }).join('');

    if (!foundToday && weekdayText.length > 0) {
        todayHours = weekdayText[0].split(': ').pop() || weekdayText[0];
    }

    return { todayHours, allHoursHtml };
}

function buildWebsiteLink(website) {
    if (!website) {
        return '<i class="fa-solid fa-globe"></i> <span>Site: Não disponível</span>';
    }

    if (!isSafeHttpUrl(website)) {
        return '<i class="fa-solid fa-globe"></i> <span>Site: Não disponível</span>';
    }

    const url = new URL(website);
    return `<i class="fa-solid fa-globe"></i> <a href="${escapeHtml(url.href)}" target="_blank" rel="noopener noreferrer" class="park-website-link">Site: ${escapeHtml(url.hostname)}</a>`;
}

function showDetailsPane(placeId, title) {
    if (!placesService) return;

    const request = {
        placeId: placeId,
        fields: [
            'name', 'formatted_address', 'website', 'formatted_phone_number',
            'photos', 'opening_hours', 'rating', 'user_ratings_total',
            'reviews', 'editorial_summary', 'address_components'
        ]
    };

    placesService.getDetails(request, (place, status) => {
        detailsContainer = document.getElementById('park-details');
        if (!detailsContainer) return;

        if (status !== google.maps.places.PlacesServiceStatus.OK) {
            detailsContainer.innerHTML = `
                <div class="details-header">
                    <h2>Detalhes do parque</h2>
                </div>
                <div class="park-content">
                    <h1>${escapeHtml(title)}</h1>
                    <p>Não foi possível carregar detalhes.</p>
                </div>
            `;
            detailsContainer.style.transition = 'transform 0.3s ease-out';
            detailsContainer.classList.remove('is-hidden');
            detailsContainer.style.transform = 'translateY(0)';
            return;
        }

        let photoUrl = '';
        if (place.photos && place.photos.length > 0) {
            photoUrl = place.photos[0].getUrl({ maxWidth: detailsContainer.clientWidth || 400 });
        }

        currentParkLocation = place.formatted_address || 'Endereço não disponível';
        currentParkName = place.name || title;
        currentParkPlaceId = placeId;
        parkAmenitiesState = PARK_AMENITIES_DATA.map((item) => ({ ...item }));

        currentParkPostalCode = place.address_components ? getPostalCode(place.address_components) : '';

        const hoursData = (place.opening_hours && place.opening_hours.weekday_text)
            ? getTodayAndAllHours(place.opening_hours.weekday_text)
            : { todayHours: 'Horário não disponível', allHoursHtml: 'Nenhum horário disponível.' };

        Promise.all([
            fetchAmenityCounts(placeId),
            fetchParkReviews(placeId),
            fetchFavoriteStatus(placeId)
        ]).then(([counts, reviews, favoriteStatus]) => {
            const reviewsCount = reviews.length;
            const reviewsHtml = reviews.length > 0
                ? reviews.map((review) => {
                    const renderStars = (rating) => {
                        let stars = '';
                        for (let i = 1; i <= 5; i++) {
                            stars += `<i class="fa-solid fa-star review-star${i <= rating ? ' is-active' : ''}"></i>`;
                        }
                        return stars;
                    };

                    const fotoSegura = escapeHtml(review.user_photo || PLACEHOLDER_AVATAR_URL);
                    const podeDenunciar = currentUserId > 0
                        && Number(review.idUsuario) !== currentUserId;
                    const botaoDenunciar = podeDenunciar
                        ? `<button type="button" data-spark-denunciar data-tipo="parque" data-id="${Number(review.idAvaliacao)}" data-autor="${escapeHtml(review.user_name || 'Usuário')}" class="review-report-button">Denunciar</button>`
                        : '';

                    return `
                    <div class="review-card">
                        <img src="${fotoSegura}"
                            class="reviewer-photo"
                            data-fallback-src="${escapeHtml(PLACEHOLDER_AVATAR_URL)}"
                            alt="Foto do Avaliador">
                        <div>
                            <p class="review-author">${escapeHtml(review.user_name || 'Usuário')}</p>
                            <div class="stars">${renderStars(Number(review.rating) || 0)}</div>
                            <p class="review-text">${escapeHtml(review.review_text)}</p>
                            <p class="review-date">${escapeHtml(review.created_at || '')}</p>
                            ${botaoDenunciar}
                        </div>
                    </div>
                    `;
                }).join('')
                : `
                <p class="park-reviews-empty">
                    Nenhuma avaliação ainda. Seja o primeiro a avaliar este parque!
                </p>
                `;

            const websiteLink = buildWebsiteLink(place.website);
            const displayedAmenities = PARK_AMENITIES_DATA.filter((item) => {
                if (item.type === 'action') return true;
                return (counts[item.label] || 0) >= 3;
            });

            const actionItem = PARK_AMENITIES_DATA.find((item) => item.type === 'action');
            const onlyActionVisible = displayedAmenities.length === 1 && displayedAmenities[0].type === 'action';
            const amenitiesListForDisplay = displayedAmenities.length === 0 || onlyActionVisible
                ? (actionItem ? [actionItem] : [])
                : displayedAmenities;

            const amenitiesCarouselHtml = amenitiesListForDisplay.map((item) => {
                const amenityColor = item.color || '#ddd';
                const count = counts[item.label] || 0;
                const countText = item.type !== 'action'
                    ? `<span class="amenity-count">(${Number(count)} votos)</span>`
                    : '';
                const isAction = item.type === 'action';
                const tag = isAction ? 'button' : 'div';
                const typeAttr = isAction ? ' type="button"' : '';
                const actionClass = isAction ? ' amenity-item--action' : '';
                const actionAttr = isAction ? ' data-open-amenities' : '';

                return `
                <${tag}${typeAttr} class="amenity-item${actionClass}"${actionAttr}>
                    <div class="amenity-icon-wrapper" style="--amenity-color: ${amenityColor};">
                        <img src="${escapeHtml(item.icon)}" alt="" class="amenity-icon" />
                    </div>
                    <p class="amenity-label">${escapeHtml(item.label)}</p>
                    ${countText}
                </${tag}>
                `;
            }).join('');

            const favorite = favoriteStatus || { logged_in: false, is_favorite: false };
            currentParkFavoriteLoggedIn = favorite.logged_in === true;
            currentParkFavorite = favorite.is_favorite === true;
            const placeIdEsc = escapeHtml(placeId);
            const favoriteButtonHtml = `
                <button id="favorite-park-button-${placeIdEsc}" type="button"
                    class="favorite-toggle-button${currentParkFavorite ? ' active' : ''}"
                    aria-pressed="${currentParkFavorite ? 'true' : 'false'}"
                    title="${currentParkFavorite ? 'Remover dos favoritos' : 'Salvar nos favoritos'}">
                    <i class="fa-${currentParkFavorite ? 'solid' : 'regular'} fa-star"></i>
                    <span>${currentParkFavorite ? 'Favoritado' : 'Favoritar'}</span>
                </button>
            `;

            const content = `
            <div class="details-header">
                <h2>Detalhes do parque</h2>
            </div>

            <div class="park-image-wrapper">
                ${photoUrl ? `<img src="${escapeHtml(photoUrl)}" alt="${escapeHtml(place.name || title)}" class="park-image-cover">` : ''}
                <button type="button" id="create-event-button-${placeIdEsc}" class="create-event-button" aria-label="Criar evento neste parque">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true"><path fill="rgba(255, 255, 255, 1)" d="M352 128C352 110.3 337.7 96 320 96C302.3 96 288 110.3 288 128L288 288L128 288C110.3 288 96 302.3 96 320C96 337.7 110.3 352 128 352L288 352L288 512C288 529.7 302.3 544 320 544C337.7 544 352 529.7 352 512L352 352L512 352C529.7 352 544 337.7 544 320C544 302.3 529.7 288 512 288L352 288L352 128z"/></svg>
                </button>
            </div>
            <div class="park-content">
                <div class="park-title-row">
                    <h1>${escapeHtml(place.name || title)}</h1>
                    ${favoriteButtonHtml}
                </div>
                <p class="park-address">${escapeHtml(currentParkLocation)}</p>

                <div class="park-info-line">
                    <i class="fa-solid fa-clock"></i>
                    <span>Horário de Hoje:</span>
                    <span class="today-hours-display">${escapeHtml(hoursData.todayHours)}</span>
                    <button type="button" class="expand-hours-button" aria-expanded="false">
                        Ver todos os dias <i class="fa-solid fa-chevron-down"></i>
                    </button>
                </div>

                <div id="full-hours" class="full-hours-dropdown hidden">
                    ${hoursData.allHoursHtml}
                </div>
                <div class="park-info-line">
                    ${websiteLink}
                </div>
                <div class="park-info-line">
                    <i class="fa-solid fa-phone"></i> <span>Telefone: ${escapeHtml(place.formatted_phone_number || 'Não disponível')}</span>
                </div>

                <h3 class="section-title">Nesse parque tem</h3>
                <div class="amenities-carousel-container">
                    <div class="amenities-carousel-track">
                        ${amenitiesCarouselHtml}
                    </div>
                </div>
                <hr class="section-divider">
                <div class="park-reviews-header">
                    <h3 class="section-title reviews-count-title">${reviewsCount} Avaliações</h3>
                    <button type="button" class="write-review-button">
                        <i class="fa-solid fa-plus"></i> Avaliar
                    </button>
                </div>
                ${reviewsHtml}
            </div>
            `;

            detailsContainer.innerHTML = content;
            detailsContainer.style.transition = 'transform 0.3s ease-out';
            detailsContainer.classList.remove('is-hidden');
            detailsContainer.style.transform = 'translateY(0)';

            const eventButton = document.getElementById(`create-event-button-${placeId}`);
            if (eventButton) {
                eventButton.addEventListener('click', openCreateEventScreen);
            }

            const favoriteButton = document.getElementById(`favorite-park-button-${placeId}`);
            if (favoriteButton) {
                favoriteButton.addEventListener('click', () => toggleParkFavorite(placeId));
            }

            const expandButton = detailsContainer.querySelector('.expand-hours-button');
            const fullHours = document.getElementById('full-hours');
            if (expandButton && fullHours) {
                expandButton.addEventListener('click', () => {
                    const isHidden = fullHours.classList.toggle('hidden');
                    const icon = expandButton.querySelector('i');
                    if (icon) icon.classList.toggle('rotate-180', !isHidden);
                    expandButton.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
                });
            }

            const writeReviewButton = detailsContainer.querySelector('.write-review-button');
            if (writeReviewButton) {
                writeReviewButton.addEventListener('click', openAddReviewModal);
            }

            const openAmenitiesButton = detailsContainer.querySelector('[data-open-amenities]');
            if (openAmenitiesButton) {
                openAmenitiesButton.addEventListener('click', () => openAllAmenitiesSelectionScreen());
            }
        }).catch(() => {
            detailsContainer.innerHTML = `
                <div class="details-header">
                    <h2>Detalhes do parque</h2>
                </div>
                <div class="park-content">
                    <h1>${escapeHtml(title)}</h1>
                    <p>Não foi possível carregar detalhes ou informações de amenidades. Tente novamente.</p>
                </div>
            `;
            detailsContainer.style.transition = 'transform 0.3s ease-out';
            detailsContainer.classList.remove('is-hidden');
            detailsContainer.style.transform = 'translateY(0)';
        });
    });
}

function fetchAmenityCounts(placeId) {
    return fetch(`${PARK_AMENITIES_URL}?place_id=${encodeURIComponent(placeId)}`, { method: 'GET' })
        .then((response) => {
            if (!response.ok) {
                throw new Error(`Erro HTTP ${response.status}`);
            }
            return response.json();
        })
        .then((data) => {
            if (data.success) {
                parkAmenityCounts = data.counts || {};
                return parkAmenityCounts;
            }
            return {};
        })
        .catch(() => ({}));
}

function fetchParkReviews(placeId) {
    return fetch(`${PARK_REVIEWS_URL}?place_id=${encodeURIComponent(placeId)}`, { method: 'GET' })
        .then((response) => {
            if (!response.ok) {
                throw new Error(`Erro HTTP ${response.status}`);
            }
            return response.json();
        })
        .then((data) => {
            if (data.success) {
                return data.reviews || [];
            }
            return [];
        })
        .catch(() => []);
}

function fetchFavoriteStatus(placeId) {
    return fetch(`${FAVORITES_API_URL}?action=status&place_id=${encodeURIComponent(placeId)}`, {
        method: 'GET',
        credentials: 'same-origin',
        cache: 'no-store'
    })
        .then((response) => {
            if (!response.ok) {
                throw new Error(`Erro HTTP ${response.status}`);
            }
            return response.json();
        })
        .then((data) => {
            if (data && data.success) {
                return { logged_in: data.logged_in === true, is_favorite: data.is_favorite === true };
            }
            return { logged_in: false, is_favorite: false };
        })
        .catch(() => ({ logged_in: false, is_favorite: false }));
}

function toggleParkFavorite(placeId) {
    const button = document.getElementById(`favorite-park-button-${placeId}`);
    if (!button) return;

    if (!currentParkFavoriteLoggedIn) {
        alert('Entre na sua conta para salvar parques favoritos.');
        window.location.href = `${SPARK_BASE_URL}auth/login/login.php`;
        return;
    }

    if (button.disabled) return;
    button.disabled = true;

    const formData = new FormData();
    formData.append('action', 'toggle');
    formData.append('place_id', placeId);
    formData.append('nome', currentParkName || 'Parque');
    formData.append('endereco', currentParkLocation || '');

    sparkCsrfHeaders()
        .then(function (headers) {
            return fetch(FAVORITES_API_URL, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: headers
            });
        })
        .then((response) => response.json())
        .then((data) => {
            if (!data || data.success !== true) {
                throw new Error((data && data.message) || 'Erro ao atualizar favorito.');
            }
            const ativo = data.favorito === true;
            currentParkFavorite = ativo;
            button.classList.toggle('active', ativo);
            button.setAttribute('aria-pressed', ativo ? 'true' : 'false');
            button.setAttribute('title', ativo ? 'Remover dos favoritos' : 'Salvar nos favoritos');
            const icon = button.querySelector('i');
            const label = button.querySelector('span');
            if (icon) icon.className = `fa-${ativo ? 'solid' : 'regular'} fa-star`;
            if (label) label.textContent = ativo ? 'Favoritado' : 'Favoritar';
            button.disabled = false;
        })
        .catch((error) => {
            alert(error && error.message ? error.message : 'Erro ao atualizar favorito.');
            button.disabled = false;
        });
}

function handleSaveAmenities() {
    const parkId = currentParkPlaceId;
    const selectedAmenities = parkAmenitiesState
        .filter((item) => item.type === 'amenity' && item.isSelected)
        .map((item) => item.label);

    if (!parkId) {
        alert('Erro ao salvar amenidades: ID do parque não encontrado.');
        return;
    }

    if (selectedAmenities.length === 0) {
        alert('Por favor, selecione pelo menos uma amenidade antes de salvar.');
        return;
    }

    const modal = document.getElementById('full-amenities-modal');
    if (modal) modal.remove();

    const promises = selectedAmenities.map((amenityName) => {
        const formData = new FormData();
        formData.append('park_place_id', parkId);
        formData.append('amenity_name', amenityName);
        formData.append('action', 'upvote');

        return sparkCsrfHeaders()
            .then(function (headers) {
                return fetch(PARK_AMENITIES_URL, {
                    method: 'POST',
                    body: formData,
                    headers: headers
                });
            })
            .then((response) => response.json())
            .then((data) => ({ success: data.success === true }))
            .catch(() => ({ success: false }));
    });

    Promise.all(promises)
        .then((results) => {
            const successful = results.filter((result) => result.success).length;
            if (successful > 0) {
                alert(`${successful} voto(s) registrado(s) com sucesso!`);
                showDetailsPane(parkId, currentParkName);
            } else {
                alert('Nenhum voto foi registrado. Verifique se você está logado.');
            }
        })
        .catch(() => {
            alert('Erro ao processar os votos. Tente novamente.');
        });
}

function addMarkerUser(position, title) {
    const marker = new google.maps.Marker({
        map,
        position,
        title
    });
    markers.push(marker);
}

function clearMarkers() {
    markers.forEach((marker) => marker.setMap(null));
    markers = [];
}

function getPostalCode(components) {
    for (const component of components) {
        if (component.types.includes('postal_code')) {
            return component.long_name;
        }
    }
    return '';
}

document.addEventListener('error', function (event) {
    const img = event.target;
    if (!img || !img.matches || !img.matches('img[data-fallback-src]')) return;
    const fallback = img.getAttribute('data-fallback-src');
    if (fallback && img.dataset.fallbackApplied !== '1') {
        img.dataset.fallbackApplied = '1';
        img.src = fallback;
    }
}, true);

document.addEventListener('DOMContentLoaded', function () {
    const filterButton = document.getElementById('filter-menu-button');
    const filterMenu = document.getElementById('filter-menu');

    if (filterButton && filterMenu) {
        filterButton.addEventListener('click', () => {
            filterMenu.classList.toggle('filter-menu-visible');
            filterMenu.classList.toggle('filter-menu-hidden');
        });

        document.addEventListener('click', (event) => {
            if (event.target.closest('.expand-hours-button')) return;
            if (!filterMenu.contains(event.target) && !filterButton.contains(event.target)) {
                filterMenu.classList.remove('filter-menu-visible');
                filterMenu.classList.add('filter-menu-hidden');
            }
        });
    }

    const radiusInput = document.getElementById('radiusInput');
    const radiusValue = document.getElementById('radiusValue');
    if (radiusInput && radiusValue) {
        radiusInput.addEventListener('input', () => {
            radiusValue.textContent = radiusInput.value;
        });
    }

    const applyButton = document.getElementById('apply-filter-button');
    if (applyButton && filterMenu) {
        applyButton.addEventListener('click', () => {
            hideDetailsPane();

            if (map) {
                buscarParquesProximos(map.getCenter());
            }

            filterMenu.classList.remove('filter-menu-visible');
            filterMenu.classList.add('filter-menu-hidden');
        });
    }

    detailsContainer = document.getElementById('park-details');
    setupDragEvents();
    setupClickToClose();
});

window.initMap = initMap;
