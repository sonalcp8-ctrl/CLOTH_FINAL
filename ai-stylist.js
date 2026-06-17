const PRODUCTS = Array.isArray(window.PRODUCTS) ? window.PRODUCTS : [];

const state = {
  activeFilter: 'all',
  activeShortcut: '',
  occasion: 'daily-wear',
  clothingType: 'western-dress',
  stream: null,
  capturedPhoto: '',
  wishlist: new Set(),
};

const cartCount = document.getElementById('cartCount');
const productCards = [...document.querySelectorAll('.product-card')];
const modal = document.getElementById('aiModal');
const openAIButtons = [document.getElementById('openAIStylist'), document.getElementById('openAIHero')].filter(Boolean);
const closeModalButton = document.getElementById('closeModal');
const photoInput = document.getElementById('photoInput');
const previewImg = document.getElementById('previewImg');
const analyseBtn = document.getElementById('analyseBtn');
const aiResults = document.getElementById('aiResults');
const aiLoading = document.getElementById('aiLoading');
const aiOutput = document.getElementById('aiOutput');
const aiAdvice = document.getElementById('aiAdvice');
const suggestedProducts = document.getElementById('suggestedProducts');
const preferenceForm = document.getElementById('preferenceForm');
const preferenceMessage = document.getElementById('preferenceMessage');
const savePreferenceBtn = document.getElementById('savePreferenceBtn');
const startCameraBtn = document.getElementById('startCameraBtn');
const captureBtn = document.getElementById('captureBtn');
const retakeBtn = document.getElementById('retakeBtn');
const uploadTriggerBtn = document.getElementById('uploadTriggerBtn');
const cameraFeed = document.getElementById('cameraFeed');
const captureCanvas = document.getElementById('captureCanvas');
const cameraPlaceholder = document.getElementById('cameraPlaceholder');
const traitBadges = document.getElementById('traitBadges');
const cameraMessage = document.getElementById('cameraMessage');
const productSearchForm = document.getElementById('productSearchForm');
const productSearchInput = document.getElementById('productSearchInput');
const clearSearchBtn = document.getElementById('clearSearchBtn');
const searchStatus = document.getElementById('searchStatus');
const searchEmptyState = document.getElementById('searchEmptyState');
const searchEmptyMessage = document.getElementById('searchEmptyMessage');
const wishlistShortcut = document.getElementById('wishlistShortcut');
const openStudioShortcut = document.getElementById('openStudioShortcut');
const stepIndicators = [...document.querySelectorAll('[data-step-indicator]')];

document.querySelectorAll('.product-img').forEach((image) => {
  image.addEventListener('error', () => {
    image.closest('.product-card')?.remove();
  }, { once: true });
});

function setStudioStep(step) {
  stepIndicators.forEach((item) => {
    item.classList.toggle('is-active', Number(item.dataset.stepIndicator) === step);
  });
}

function prettifyCategory(value) {
  return value
    .split('-')
    .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
    .join(' ');
}

function normalizeSearchText(value) {
  return String(value)
    .toLowerCase()
    .replace(/[-_,/]+/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
}

function expandSearchQuery(query) {
  const normalized = normalizeSearchText(query);
  const aliasMap = {
    men: ['mens', 'man', 'male', 'boys'],
    women: ['womens', 'woman', 'female', 'girls', 'ladies'],
    kids: ['kid', 'kidswear', 'children', 'baby'],
    saree: ['sari', 'sarees'],
    western: ['western dress', 'gown', 'dress'],
    casual: ['casual wear', 'daily wear', 'everyday'],
    formal: ['formal wear', 'office wear', 'workwear'],
    wedding: ['bridal', 'festive', 'ethnic'],
    beauty: ['makeup', 'skincare', 'fragrance'],
    home: ['home decor', 'kitchen', 'living'],
  };

  const terms = new Set([normalized]);
  normalized.split(' ').forEach((word) => {
    terms.add(word);
    (aliasMap[word] || []).forEach((alias) => terms.add(alias));
  });

  if (normalized in aliasMap) {
    aliasMap[normalized].forEach((alias) => terms.add(alias));
  }

  return [...terms].filter(Boolean);
}

function getShortcutTerms(shortcut) {
  const terms = {
    women: ['women', 'woman', 'womens', 'female', 'ladies'],
    men: ['men', 'man', 'mens', 'male'],
    kids: ['kids', 'kid', 'kidswear', 'children', 'baby', 'girls', 'boys'],
  };

  return terms[shortcut] || [];
}

function matchesShortcutFilter(card, searchableWords) {
  if (state.activeShortcut === '') {
    return true;
  }

  const shortcutTerms = getShortcutTerms(state.activeShortcut);
  const hasShortcutTerm = shortcutTerms.some((term) => searchableWords.includes(term));
  const category = card.dataset.category || '';
  const gender = card.dataset.gender || '';
  const productKind = card.dataset.productKind || '';

  if (state.activeShortcut === 'women') {
    const womenClothingCategories = ['saree', 'western-dress', 'classical-suit', 'formal', 'tops', 'activewear', 'denim'];
    return productKind === 'clothing' && gender === 'women' && womenClothingCategories.includes(category);
  }

  if (state.activeShortcut === 'men') {
    const menClothingCategories = ['mens-casual', 'classical-suit', 'formal', 'activewear', 'denim'];
    return productKind === 'clothing' && gender === 'men' && menClothingCategories.includes(category);
  }

  if (state.activeShortcut === 'kids') {
    return productKind === 'clothing' && (gender === 'kids' || category === 'kidswear' || hasShortcutTerm);
  }

  return hasShortcutTerm;
}

function getClothCategories(clothingType) {
  return {
    saree: ['saree'],
    'western-dress': ['western-dress'],
    'casual-wear': ['tops', 'denim', 'mens-casual', 'activewear'],
    'formal-wear': ['formal'],
  }[clothingType] || [];
}

function getOccasionTerms(occasion) {
  return {
    party: ['party', 'premium', 'fashion', 'sequin', 'cocktail'],
    office: ['office', 'formal', 'workwear', 'minimal'],
    wedding: ['wedding', 'bridal', 'festive', 'ethnic', 'traditional'],
    'daily-wear': ['daily', 'casual', 'everyday', 'minimal', 'latest'],
  }[occasion] || [];
}

function filterProductCards(predicate, label) {
  let visibleCount = 0;

  if (productSearchInput) {
    productSearchInput.value = '';
  }
  state.activeShortcut = '';
  state.activeFilter = 'all';
  setNavSearchActive(null);
  document.querySelectorAll('.filter-btn').forEach((item) => item.classList.remove('active'));
  document.querySelector('.filter-btn[data-filter="all"]')?.classList.add('active');

  productCards.forEach((card) => {
    const visible = predicate(card);
    if (visible) {
      visibleCount += 1;
    }
    card.classList.toggle('hidden', !visible);
  });

  if (clearSearchBtn) {
    clearSearchBtn.classList.remove('visible');
  }
  if (searchEmptyState) {
    searchEmptyState.hidden = visibleCount !== 0;
  }
  if (searchStatus) {
    searchStatus.textContent = `${label} (${visibleCount})`;
  }
}

function filterByClothingType(clothingType) {
  const categories = getClothCategories(clothingType);
  filterProductCards(
    (card) => categories.includes(card.dataset.category || ''),
    `${prettifyCategory(clothingType)} dresses`
  );
}

function filterByOccasion(occasion) {
  const terms = getOccasionTerms(occasion);
  filterProductCards((card) => {
    const searchableWords = normalizeSearchText([
      card.dataset.name,
      card.dataset.category,
      card.dataset.tags,
    ].join(' ')).split(' ');
    return terms.some((term) => searchableWords.includes(term));
  }, `${prettifyCategory(occasion)} picks`);
}

function updateSearchStatus(visibleCount, query, rawQuery = query) {
  if (!searchStatus) return;

  if (query === '' && state.activeFilter === 'all') {
    searchStatus.textContent = `Browse all products (${visibleCount})`;
    return;
  }

  if (query === '') {
    searchStatus.textContent = `${prettifyCategory(state.activeFilter)} results (${visibleCount})`;
    return;
  }

  searchStatus.textContent = `Showing results for "${rawQuery}" (${visibleCount})`;
}

function setSearchQuery(query) {
  state.activeShortcut = normalizeSearchText(query);
  if (productSearchInput) {
    productSearchInput.value = query;
    productSearchInput.focus();
  }
  document.querySelectorAll('.filter-btn').forEach((item) => item.classList.remove('active'));
  document.querySelector('.filter-btn[data-filter="all"]')?.classList.add('active');
  applyFilter('all');
}

function applyShortcutFilter(shortcut) {
  state.activeShortcut = normalizeSearchText(shortcut);
  state.activeFilter = 'all';

  if (productSearchInput) {
    productSearchInput.value = '';
  }

  document.querySelectorAll('.filter-btn').forEach((item) => item.classList.remove('active'));
  document.querySelector('.filter-btn[data-filter="all"]')?.classList.add('active');

  let visibleCount = 0;
  productCards.forEach((card) => {
    const category = card.dataset.category || '';
    const gender = card.dataset.gender || '';
    const kind = card.dataset.productKind || '';
    let visible = false;

    if (state.activeShortcut === 'women') {
      visible = gender === 'women'
        && kind === 'clothing'
        && ['saree', 'western-dress', 'classical-suit', 'formal', 'tops', 'activewear', 'denim'].includes(category);
    } else if (state.activeShortcut === 'men') {
      visible = gender === 'men'
        && kind === 'clothing'
        && ['mens-casual', 'classical-suit', 'formal', 'activewear', 'denim'].includes(category);
    } else if (state.activeShortcut === 'kids') {
      visible = kind === 'clothing' && (gender === 'kids' || category === 'kidswear');
    }

    if (visible) {
      visibleCount += 1;
    }
    card.classList.toggle('hidden', !visible);
  });

  if (clearSearchBtn) {
    clearSearchBtn.classList.remove('visible');
  }
  if (searchEmptyState) {
    searchEmptyState.hidden = visibleCount !== 0;
  }
  if (searchStatus) {
    searchStatus.textContent = `${state.activeShortcut.charAt(0).toUpperCase() + state.activeShortcut.slice(1)} clothing (${visibleCount})`;
  }
}

function setNavSearchActive(activeButton = null) {
  document.querySelectorAll('.nav-tab-btn').forEach((button) => {
    button.classList.toggle('active', button === activeButton);
  });
}

function setCameraMessage(message) {
  if (cameraMessage) {
    cameraMessage.textContent = message;
  }
}

function selectedPaymentMethod() {
  return document.getElementById('prefPaymentMethod')?.value || 'cod';
}

function persistPaymentMethod() {
  window.localStorage.setItem('preferredPaymentMethod', selectedPaymentMethod());
}

function showToast(message) {
  let toast = document.getElementById('cartToast');

  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'cartToast';
    toast.className = 'cart-toast';
    document.body.appendChild(toast);
  }

  toast.textContent = message;
  toast.classList.add('show');
  window.clearTimeout(showToast.timeoutId);
  showToast.timeoutId = window.setTimeout(() => toast.classList.remove('show'), 2600);
}

function escapeHtml(value) {
  return String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

async function postForm(url, data) {
  const response = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams(data),
  });

  const text = await response.text();
  let result;

  try {
    result = JSON.parse(text);
  } catch (error) {
    throw new Error(text.trim() || 'The server returned an unreadable response.');
  }

  if (!response.ok) {
    throw new Error(result.message || 'The request could not be completed.');
  }

  return result;
}

async function refreshCartCount() {
  try {
    const response = await fetch('cart.php?action=count');
    const data = await response.json();

    if (cartCount) {
      cartCount.textContent = data.count ?? 0;
    }
  } catch (error) {
    console.error('Could not refresh cart count', error);
  }
}

function customerPayload() {
  return {
    email: document.getElementById('prefEmail')?.value.trim() || '',
    name: document.getElementById('prefName')?.value.trim() || 'Guest User',
  };
}

async function addToCart(button) {
  const result = await postForm('cart.php', { action: 'add', id: button.dataset.id });

  if (result.success) {
    if (cartCount) {
      cartCount.textContent = result.count;
    }

    showToast(`${button.dataset.name} added to bag.`);
  }
}

function applyFilter(filter = state.activeFilter) {
  state.activeFilter = filter;
  if (filter !== 'all') {
    state.activeShortcut = '';
  }
  const query = productSearchInput?.value.trim() || '';
  const normalizedQuery = normalizeSearchText(query);
  const queryTerms = expandSearchQuery(query);
  let visibleCount = 0;

  productCards.forEach((card) => {
    const matchesFilter = filter === 'all' || card.dataset.category === filter;
    const searchableText = normalizeSearchText([
      card.dataset.name,
      card.dataset.category,
      card.dataset.color,
      card.dataset.tags,
    ].join(' '));
    const searchableWords = searchableText.split(' ');
    const matchesShortcut = matchesShortcutFilter(card, searchableWords);
    const matchesSearch = state.activeShortcut !== ''
      || normalizedQuery === ''
      || queryTerms.some((term) => searchableText.includes(term));
    const visible = matchesFilter && matchesShortcut && matchesSearch;
    if (visible) {
      visibleCount += 1;
    }
    card.classList.toggle('hidden', !visible);
  });

  if (clearSearchBtn) {
    clearSearchBtn.classList.toggle('visible', query !== '');
  }

  if (searchEmptyState) {
    searchEmptyState.hidden = visibleCount !== 0;
  }

  if (searchEmptyMessage && visibleCount === 0 && query !== '') {
    searchEmptyMessage.textContent = `No products found for "${query}". Try searching with words like saree, western dress, men shirt, kids wear, beauty, or formal wear.`;
  } else if (searchEmptyMessage) {
    searchEmptyMessage.textContent = 'Try searching with words like saree, western dress, men shirt, kids wear, beauty, or formal wear.';
  }

  updateSearchStatus(visibleCount, normalizedQuery, query);
}

function openModal() {
  modal?.classList.add('open');
  modal?.setAttribute('aria-hidden', 'false');
  setCameraMessage('Photo optional hai. Camera/upload use karein, ya manual body type ke saath recommendations dekhein.');
  setStudioStep(1);
}

function closeModal() {
  modal?.classList.remove('open');
  modal?.setAttribute('aria-hidden', 'true');
  resetCapturedState();
  stopCamera();
}

function stopCamera() {
  if (state.stream) {
    state.stream.getTracks().forEach((track) => track.stop());
    state.stream = null;
  }
  cameraFeed.srcObject = null;
  cameraFeed.style.display = 'none';
  captureBtn.disabled = true;
}

function resetCapturedState() {
  state.capturedPhoto = '';
  previewImg.removeAttribute('src');
  previewImg.style.display = 'none';
  cameraPlaceholder.style.display = 'flex';
  analyseBtn.disabled = false;
}

function waitForCameraReady() {
  return new Promise((resolve, reject) => {
    const onLoaded = async () => {
      try {
        await cameraFeed.play();
        resolve();
      } catch (error) {
        reject(error);
      }
    };

    if (cameraFeed.readyState >= 2) {
      onLoaded();
      return;
    }

    cameraFeed.onloadedmetadata = onLoaded;
    cameraFeed.onerror = reject;
  });
}

async function startCamera() {
  if (!navigator.mediaDevices?.getUserMedia) {
    preferenceMessage.textContent = 'Camera support is not available in this browser.';
    setCameraMessage('Is browser me camera support available nahi hai.');
    return;
  }

  try {
    stopCamera();
    resetCapturedState();
    setCameraMessage('Camera permission mangi ja rahi hai...');

    state.stream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'user', width: { ideal: 480 }, height: { ideal: 640 } },
      audio: false,
    });
    cameraFeed.srcObject = state.stream;
    await waitForCameraReady();
    cameraFeed.style.display = 'block';
    cameraPlaceholder.style.display = 'none';
    captureBtn.disabled = false;
    setCameraMessage('Camera live hai. Ab Capture dabaiye.');
  } catch (error) {
    try {
      state.stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
      cameraFeed.srcObject = state.stream;
      await waitForCameraReady();
      cameraFeed.style.display = 'block';
      cameraPlaceholder.style.display = 'none';
      captureBtn.disabled = false;
      setCameraMessage('Camera live hai. Ab Capture dabaiye.');
    } catch (fallbackError) {
      preferenceMessage.textContent = 'Allow camera access and try again.';
      setCameraMessage('Camera start nahi hua. Permission allow karke dobara try karein.');
      stopCamera();
    }
  }
}

function setCapturedPreview(dataUrl) {
  state.capturedPhoto = dataUrl;
  previewImg.src = dataUrl;
  previewImg.style.display = 'block';
  cameraFeed.style.display = 'none';
  cameraPlaceholder.style.display = 'none';
  analyseBtn.disabled = false;
  setCameraMessage('Photo ready hai. Ab scan run kar sakte hain.');
  setStudioStep(2);
}

function capturePhoto() {
  if (!state.stream || cameraFeed.readyState < 2) {
    setCameraMessage('Camera abhi ready nahi hai. 1 second baad dobara try karein.');
    return;
  }

  const context = captureCanvas.getContext('2d');
  const width = cameraFeed.videoWidth || 480;
  const height = cameraFeed.videoHeight || 640;

  captureCanvas.width = width;
  captureCanvas.height = height;
  context.drawImage(cameraFeed, 0, 0, width, height);
  setCapturedPreview(captureCanvas.toDataURL('image/jpeg', 0.9));
  stopCamera();
}

function extractImageMetrics(dataUrl) {
  return new Promise((resolve) => {
    const image = new Image();
    image.onload = () => {
      const sampleCanvas = document.createElement('canvas');
      const sampleContext = sampleCanvas.getContext('2d');
      const width = 120;
      const height = Math.max(1, Math.round((image.height / image.width) * width));

      sampleCanvas.width = width;
      sampleCanvas.height = height;
      sampleContext.drawImage(image, 0, 0, width, height);

      const { data } = sampleContext.getImageData(0, 0, width, height);
      let brightnessTotal = 0;
      for (let index = 0; index < data.length; index += 4) {
        brightnessTotal += (data[index] + data[index + 1] + data[index + 2]) / 3;
      }

      const pixels = data.length / 4;
      const brightness = pixels > 0 ? brightnessTotal / pixels : 145;
      const heightRatio = image.height / image.width;
      const shoulderRatio = 0.86 + Math.min(0.35, heightRatio / 6);

      resolve({
        brightness: brightness.toFixed(2),
        height_ratio: heightRatio.toFixed(2),
        shoulder_ratio: shoulderRatio.toFixed(2),
      });
    };
    image.onerror = () => resolve({});
    image.src = dataUrl;
  });
}

function renderTraitBadges(traits) {
  traitBadges.innerHTML = '';
  const bodyTypeBadge = document.createElement('span');
  bodyTypeBadge.className = 'trait-badge body-type-badge';
  bodyTypeBadge.textContent = `Body Type: ${traits.body_type || 'average'}`;
  traitBadges.appendChild(bodyTypeBadge);

  [
    `Posture: ${traits.posture}`,
    `Height Ratio: ${traits.height_ratio}`,
    `Shoulders: ${traits.shoulder_width}`,
    `Dress Type: ${state.clothingType.replace('-', ' ')}`,
    `Occasion: ${state.occasion.replace('-', ' ')}`,
  ].forEach((label) => {
    const badge = document.createElement('span');
    badge.className = 'trait-badge';
    badge.textContent = label;
    traitBadges.appendChild(badge);
  });
}

function askSizeBeforeBuy(productId) {
  const sizeModal = document.getElementById('sizeModal');
  const confirmButton = document.getElementById('confirmSizeBtn');
  const cancelButton = document.getElementById('cancelSizeBtn');
  const sizeButtons = [...document.querySelectorAll('.size-option')];

  if (!sizeModal || !confirmButton || sizeButtons.length === 0) {
    const fallbackSize = window.prompt('Select size: XS, S, M, L, XL, XXL, Free Size', 'M');
    if (fallbackSize) {
      persistPaymentMethod();
      window.location.href = `cart.php?action=buy_now&id=${productId}&size=${encodeURIComponent(fallbackSize)}`;
    }
    return;
  }

  let selectedSize = '';
  sizeButtons.forEach((button) => button.classList.remove('active'));
  sizeModal.classList.add('open');
  sizeModal.setAttribute('aria-hidden', 'false');

  const closeSizeModal = () => {
    sizeModal.classList.remove('open');
    sizeModal.setAttribute('aria-hidden', 'true');
  };

  const cleanup = () => {
    sizeButtons.forEach((button) => button.removeEventListener('click', selectSize));
    confirmButton.removeEventListener('click', confirmSize);
    cancelButton?.removeEventListener('click', cancelSize);
    sizeModal.removeEventListener('click', backdropClose);
  };

  const selectSize = (event) => {
    selectedSize = event.currentTarget.dataset.size || '';
    sizeButtons.forEach((button) => button.classList.toggle('active', button === event.currentTarget));
  };

  const confirmSize = () => {
    if (selectedSize === '') {
      showToast('Please select a size first.');
      return;
    }
    cleanup();
    closeSizeModal();
    persistPaymentMethod();
    window.location.href = `cart.php?action=buy_now&id=${productId}&size=${encodeURIComponent(selectedSize)}`;
  };

  const cancelSize = () => {
    cleanup();
    closeSizeModal();
  };

  const backdropClose = (event) => {
    if (event.target === sizeModal) {
      cancelSize();
    }
  };

  sizeButtons.forEach((button) => button.addEventListener('click', selectSize));
  confirmButton.addEventListener('click', confirmSize);
  cancelButton?.addEventListener('click', cancelSize);
  sizeModal.addEventListener('click', backdropClose);
}

function buyNow(productId) {
  askSizeBeforeBuy(productId);
}

function updateWishlistButtons() {
  document.querySelectorAll('.save-btn, .like-btn').forEach((button) => {
    const active = state.wishlist.has(Number(button.dataset.id));
    button.classList.toggle('active', active);
  });
}

async function toggleWishlist(button) {
  const payload = {
    action: 'toggle-wishlist',
    product_id: button.dataset.id,
    ...customerPayload(),
  };
  const data = await postForm('api.php', payload);

  if (data.success) {
    const id = Number(button.dataset.id);
    if (data.active) {
      state.wishlist.add(id);
      showToast(`${button.dataset.name} saved to wishlist.`);
    } else {
      state.wishlist.delete(id);
      showToast(`${button.dataset.name} removed from wishlist.`);
    }
    updateWishlistButtons();
  }
}

function productCardActions(product) {
  return `
    <div class="suggested-meta">
      <span>₹${Number(product.price).toFixed(2)}</span>
      <div class="suggested-btns">
        <button type="button" class="mini-cart-btn" data-id="${product.id}" data-name="${product.name}">Add</button>
        <button type="button" class="mini-buy-btn" data-id="${product.id}">Buy</button>
      </div>
    </div>
  `;
}

function getBodyTypeStylingTip(bodyType, category) {
  const tips = {
    slim: {
      saree: 'Slim body ke liye heavy embroidery aur border wale sarees best hain — yeh silhouette add karte hain.',
      'western-dress': 'A-line aur fit-and-flare dresses aapki figure ko perfectly balance karenge.',
      formal: 'Structured blazers aur belted dresses aapke slim frame ko define karenge.',
      'classical-suit': 'Flared anarkalis aur heavy dupattas aapke look mein volume laayenge.',
    },
    curvy: {
      saree: 'Georgette aur chiffon sarees drape beautifully — empire waist blouse best rahega.',
      'western-dress': 'Wrap dresses aur empire waist styles aapke curves ko flatter karenge.',
      formal: 'Single-button blazers aur straight-cut trousers elongate your silhouette.',
      'classical-suit': 'Straight-cut suits aur A-line kameez aapke figure ko balance karenge.',
    },
    petite: {
      saree: 'Lightweight sarees with vertical stripes height add karte hain. Heels zaroor pehnen!',
      'western-dress': 'Mini aur midi length dresses best lagti hain — monochrome looks taller.',
      formal: 'High-waist pants aur cropped blazers leg length badhate dikhte hain.',
      'classical-suit': 'High-slit kurtas aur churidar pyjama petite figures ke liye ideal hain.',
    },
    average: {
      saree: 'Koi bhi style suit karta hai! Silk aur cotton dono options explore karein.',
      'western-dress': 'You can carry any style! Try bold prints aur statement sleeves.',
      formal: 'Classic cuts mein aap always confident dikhenge — solid colors best hain.',
      'classical-suit': 'Straight aur A-line dono options aapke liye equally good hain.',
    },
  };
  const bt = (tips[bodyType] || tips.average);
  return bt[category] || bt['saree'] || 'Yeh style aapki body type ke saath bahut accha match karega!';
}

function renderRecommendations(products) {
  suggestedProducts.innerHTML = '';

  products.forEach((product) => {
    const card = document.createElement('article');
    card.className = 'suggested-card';
    card.style.cursor = 'pointer';

    const currentBodyType = window._lastBodyType || 'average';
    const stylingTip = getBodyTypeStylingTip(currentBodyType, product.category);

    card.innerHTML = `
      <img src="${product.img}" alt="${product.name}">
      <div class="suggested-copy">
        <span class="match-banner">${product.match_label || 'Recommended match'}</span>
        <h3>${product.name}</h3>
        <p class="rec-reason">${product.reason || 'This ' + product.category + ' pick matches your scan perfectly.'}</p>
        <div class="styling-tip" style="
          background: rgba(233,30,140,0.08); border: 1px solid rgba(233,30,140,0.2);
          border-radius: 12px; padding: 10px 12px; margin: 8px 0;
          font-size: 0.82rem; color: #7a2040; line-height: 1.5;
        ">
          💡 <strong>Styling tip for you:</strong> ${stylingTip}
        </div>
        ${productCardActions(product)}
      </div>
    `;
    suggestedProducts.appendChild(card);
  });

  suggestedProducts.querySelectorAll('.mini-cart-btn').forEach((button) => {
    button.addEventListener('click', async () => {
      const result = await postForm('cart.php', { action: 'add', id: button.dataset.id });
      if (result.success) {
        cartCount.textContent = result.count;
        button.textContent = 'Added';
        button.disabled = true;
      }
    });
  });

  suggestedProducts.querySelectorAll('.mini-buy-btn').forEach((button) => {
    button.addEventListener('click', () => buyNow(button.dataset.id));
  });
}

function highlightSuggested(ids) {
  productCards.forEach((card) => {
    card.classList.toggle('ai-suggested', ids.includes(Number(card.dataset.id)));
  });
}

async function savePreference(event) {
  event.preventDefault();

  const formData = new FormData(preferenceForm);
  const payload = Object.fromEntries(formData.entries());
  payload.action = 'save-preference';
  payload.favourite_style = payload.favourite_style || '';
  payload.size_top = payload.size_top || '';
  payload.size_bottom = payload.size_bottom || '';
  payload.budget = payload.budget || '';
  payload.payment_method = payload.payment_method || selectedPaymentMethod();

  savePreferenceBtn.disabled = true;
  let data;
  try {
    data = await postForm('api.php', payload);
    preferenceMessage.textContent = data.message;
  } catch (error) {
    savePreferenceBtn.disabled = false;
    preferenceMessage.textContent = error.message || 'Preference could not be saved.';
    return;
  }
  savePreferenceBtn.disabled = false;
  persistPaymentMethod();

  if (data.success && (data.saved || data.saved === false)) {
    preferenceForm.querySelectorAll('input, select').forEach((field) => {
      field.readOnly = true;
      field.disabled = true;
    });
    savePreferenceBtn.disabled = true;
  }
}

async function analyseStyle() {
  const { email, name } = customerPayload();
  if (email === '' || name === '') {
    preferenceMessage.textContent = 'Enter your name and email before starting the scan.';
    return;
  }

  persistPaymentMethod();

  aiResults.style.display = 'block';
  aiLoading.style.display = 'flex';
  aiOutput.style.display = 'none';
  analyseBtn.disabled = true;
  preferenceMessage.textContent = state.capturedPhoto
    ? 'Analysing your photo and selected style...'
    : 'Photo nahi mila, manual/default body metrics ke saath recommendations bana rahe hain.';

  const metrics = state.capturedPhoto ? await extractImageMetrics(state.capturedPhoto) : {};
  const payload = {
    action: 'scan-body',
    email,
    name,
    occasion: state.occasion,
    clothing_type: state.clothingType,
    manual_body_type: document.getElementById('manualBodyType')?.value || '',
    photo_data: state.capturedPhoto,
    ...metrics,
  };

  let result;
  try {
    result = await postForm('api.php', payload);
  } catch (error) {
    aiLoading.style.display = 'none';
    aiOutput.style.display = 'block';
    aiAdvice.innerHTML = `<p>${escapeHtml(error.message || 'Recommendations could not be loaded.')}</p>`;
    preferenceMessage.textContent = 'Recommendations load nahi ho paayi. Details result box me dekhein.';
    analyseBtn.disabled = false;
    return;
  }
  analyseBtn.disabled = false;

  if (!result.success) {
    aiLoading.style.display = 'none';
    aiOutput.style.display = 'block';
    aiAdvice.innerHTML = `<p>${escapeHtml(result.message)}</p>`;
    return;
  }

  window._lastBodyType = result.traits?.body_type || 'average';
  renderTraitBadges(result.traits);
  aiAdvice.innerHTML = `
    <h3>Body Scan Result</h3>
    <div class="body-type-result">${escapeHtml(window._lastBodyType)}</div>
    <p>${result.advice}</p>
    <p class="saved-note">${result.preference_saved ? 'Your saved preference and budget were used.' : 'Default matching was used.'}</p>
  `;

  renderRecommendations(result.recommendations);
  highlightSuggested(result.recommendations.map((product) => Number(product.id)));
  aiLoading.style.display = 'none';
  aiOutput.style.display = 'block';
  preferenceMessage.textContent = 'Recommendations ready.';
  setStudioStep(4);
}

function syncStudioSelections() {
  const activeCloth = document.querySelector('.cloth-btn.active');
  const activeOccasion = document.querySelector('.occ-btn.active');

  if (activeCloth?.dataset.cloth) {
    state.clothingType = activeCloth.dataset.cloth;
  }

  if (activeOccasion?.dataset.occ) {
    state.occasion = activeOccasion.dataset.occ;
  }

  if (analyseBtn) {
    analyseBtn.disabled = false;
  }
}

async function loadCustomerProfile() {
  const data = await fetch('api.php?action=customer-profile').then((response) => response.json());
  const profile = data.profile || null;
  const paymentField = document.getElementById('prefPaymentMethod');
  const savedPaymentMethod = window.localStorage.getItem('preferredPaymentMethod');

  if (Array.isArray(data.wishlist)) {
    state.wishlist = new Set(data.wishlist.map(Number));
    updateWishlistButtons();
  }

  if (savedPaymentMethod && paymentField) {
    paymentField.value = savedPaymentMethod;
  }

  if (!profile) return;

  const mapping = {
    prefName: profile.name || '',
    prefEmail: profile.email || '',
    prefStyle: profile.favourite_style || '',
    prefColor: profile.favourite_color || '',
    prefSizeTop: profile.size_top || '',
    prefSizeBottom: profile.size_bottom || '',
    prefBudget: profile.budget || '',
  };

  Object.entries(mapping).forEach(([id, value]) => {
    const field = document.getElementById(id);
    if (field && value !== null && value !== undefined) {
      field.value = value;
    }
  });
}

document.querySelectorAll('.filter-btn').forEach((button) => {
  button.addEventListener('click', () => {
    if (button.dataset.filter === 'ai') {
      openModal();
      return;
    }
    state.activeShortcut = '';
    setNavSearchActive(null);
    if (productSearchInput) {
      productSearchInput.value = '';
    }
    document.querySelectorAll('.filter-btn').forEach((item) => item.classList.remove('active'));
    button.classList.add('active');
    applyFilter(button.dataset.filter);
  });
});

productSearchForm?.addEventListener('submit', (event) => {
  event.preventDefault();
  state.activeShortcut = '';
  setNavSearchActive(null);
  applyFilter();
  document.getElementById('products')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
});

productSearchInput?.addEventListener('input', () => {
  state.activeShortcut = '';
  setNavSearchActive(null);
  applyFilter();
});

clearSearchBtn?.addEventListener('click', () => {
  state.activeShortcut = '';
  if (productSearchInput) {
    productSearchInput.value = '';
    productSearchInput.focus();
  }
  setNavSearchActive(null);
  applyFilter();
});

document.querySelectorAll('.nav-tab-btn[data-search-shortcut]').forEach((button) => {
  button.addEventListener('click', () => {
    setNavSearchActive(button);
    applyShortcutFilter(button.dataset.searchShortcut || '');
    document.getElementById('products')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
});

wishlistShortcut?.addEventListener('click', () => {
  const wishlistIds = [...state.wishlist];
  if (wishlistIds.length === 0) {
    showToast('Wishlist is empty right now.');
    return;
  }

  if (productSearchInput) {
    productSearchInput.value = '';
  }
  state.activeFilter = 'all';
  document.querySelectorAll('.filter-btn').forEach((item) => item.classList.remove('active'));
  document.querySelector('.filter-btn[data-filter="all"]')?.classList.add('active');

  let visibleCount = 0;
  productCards.forEach((card) => {
    const visible = wishlistIds.includes(Number(card.dataset.id));
    if (visible) {
      visibleCount += 1;
    }
    card.classList.toggle('hidden', !visible);
  });

  if (clearSearchBtn) {
    clearSearchBtn.classList.remove('visible');
  }

  if (searchStatus) {
    searchStatus.textContent = `Wishlist picks (${visibleCount})`;
  }

  document.getElementById('products')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
});

openStudioShortcut?.addEventListener('click', openModal);

document.querySelectorAll('.add-to-cart').forEach((button) => {
  button.addEventListener('click', () => addToCart(button));
});

document.addEventListener('click', (event) => {
  const buyButton = event.target.closest('.buy-now-btn');
  if (buyButton) {
    buyNow(buyButton.dataset.id);
  }
});

document.querySelectorAll('.save-btn, .like-btn').forEach((button) => {
  button.addEventListener('click', () => toggleWishlist(button));
});

document.querySelectorAll('.occ-btn').forEach((button) => {
  button.addEventListener('click', () => {
    document.querySelectorAll('.occ-btn').forEach((item) => item.classList.remove('active'));
    button.classList.add('active');
    state.occasion = button.dataset.occ;
    filterByOccasion(state.occasion);
    if (state.capturedPhoto) {
      setStudioStep(3);
    }
  });
});

document.querySelectorAll('.cloth-btn').forEach((button) => {
  button.addEventListener('click', () => {
    document.querySelectorAll('.cloth-btn').forEach((item) => item.classList.remove('active'));
    button.classList.add('active');
    state.clothingType = button.dataset.cloth;
    filterByClothingType(state.clothingType);
    if (state.capturedPhoto) {
      setStudioStep(2);
    }
  });
});

openAIButtons.forEach((button) => button.addEventListener('click', openModal));
closeModalButton?.addEventListener('click', closeModal);
modal?.addEventListener('click', (event) => {
  if (event.target === modal) closeModal();
});

preferenceForm?.addEventListener('submit', savePreference);
startCameraBtn?.addEventListener('click', startCamera);
captureBtn?.addEventListener('click', capturePhoto);
retakeBtn?.addEventListener('click', async () => {
  resetCapturedState();
  await startCamera();
});
uploadTriggerBtn?.addEventListener('click', () => photoInput?.click());

photoInput?.addEventListener('change', () => {
  const [file] = photoInput.files || [];
  if (!file) return;
  if (!file.type.startsWith('image/')) {
    setCameraMessage('Sirf image file upload karein.');
    return;
  }
  const reader = new FileReader();
  reader.onload = (event) => {
    stopCamera();
    setCapturedPreview(event.target.result);
  };
  reader.readAsDataURL(file);
  photoInput.value = '';
});

document.getElementById('prefPaymentMethod')?.addEventListener('change', persistPaymentMethod);

analyseBtn?.addEventListener('click', analyseStyle);

document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape') closeModal();
});

refreshCartCount();
loadCustomerProfile();
syncStudioSelections();
