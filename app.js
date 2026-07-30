const form = document.querySelector('#form');
const cv = document.querySelector('#cv');
const pagesPreview = document.querySelector('#cv-pages');
const entriesInput = document.querySelector('#entries-json');
const socialsInput = document.querySelector('#socials-json');
const socialNetworks = {
  whatsapp: { label: 'WhatsApp', icon: '☎' },
  tiktok: { label: 'TikTok', icon: '♪' },
  facebook: { label: 'Facebook', icon: 'f' },
  linkedin: { label: 'LinkedIn', icon: 'in' },
  instagram: { label: 'Instagram', icon: '◎' },
  youtube: { label: 'YouTube', icon: '▶' },
  other: { label: 'Otra red', icon: '↗' },
};
const fontStacks = {
  Arial: 'Arial, sans-serif',
  Calibri: 'Calibri, Arial, sans-serif',
  Georgia: 'Georgia, serif',
  'Times New Roman': '"Times New Roman", serif',
  Verdana: 'Verdana, sans-serif',
  'Trebuchet MS': '"Trebuchet MS", sans-serif',
  'Courier New': '"Courier New", monospace',
};
const itemFields = {
  hobbies: [
    { name: 'hobby', placeholder: 'Afición' },
  ],
  skills: [
    { name: 'software', placeholder: 'Software o habilidad' },
  ],
  experience: [
    { name: 'year', placeholder: 'Año', type: 'number' },
    { name: 'role', placeholder: 'Cargo' },
    { name: 'company', placeholder: 'Empresa' },
    { name: 'description', placeholder: 'Detalle', element: 'textarea' },
  ],
  education: [
    { name: 'level', placeholder: 'Nivel académico' },
    { name: 'year', placeholder: 'Año', type: 'number' },
    { name: 'program', placeholder: 'Carrera o programa' },
    { name: 'institution', placeholder: 'Institución' },
  ],
  extra: [
    { name: 'category', placeholder: 'Categoría' },
    { name: 'title', placeholder: 'Título' },
    { name: 'year', placeholder: 'Año', type: 'number' },
    { name: 'description', placeholder: 'Detalle', element: 'textarea' },
  ],
};

let photoObjectUrl = null;
let backgroundObjectUrl = null;

function createElement(tag, className, text) {
  const element = document.createElement(tag);
  if (className) element.className = className;
  if (text !== undefined) element.textContent = text;
  return element;
}

function addItem(type, values = {}) {
  const container = document.querySelector(`#${type}`);
  if (!container || !itemFields[type]) return;

  const item = createElement('div', 'item');
  itemFields[type].forEach((field) => {
    const label = createElement('label', 'item-field');
    label.append(createElement('span', 'sr-only', field.placeholder));
    const input = document.createElement(field.element || 'input');
    input.name = field.name;
    input.placeholder = field.placeholder;
    input.setAttribute('aria-label', field.placeholder);
    input.maxLength = field.name === 'description' ? 5000 : 255;
    if (field.type) input.type = field.type;
    if (field.name === 'year') {
      input.min = '1900';
      input.max = String(CURRENT_YEAR + 10);
      input.value = values[field.name] || CURRENT_YEAR;
    } else {
      input.value = values[field.name] || '';
    }
    label.append(input);
    item.append(label);
  });

  const remove = createElement('button', 'remove', 'Eliminar');
  remove.type = 'button';
  remove.addEventListener('click', () => {
    item.remove();
    render();
  });
  item.append(remove);
  container.append(item);
  render();
}

function addSocial(values = {}) {
  const item = createElement('div', 'item social-item');
  const networkLabel = createElement('label', 'item-field');
  networkLabel.append(createElement('span', 'sr-only', 'Red social'));
  const select = document.createElement('select');
  select.name = 'network';
  select.setAttribute('aria-label', 'Red social');
  Object.entries(socialNetworks).forEach(([value, data]) => {
    const option = document.createElement('option');
    option.value = value;
    option.textContent = data.label;
    select.append(option);
  });
  select.value = values.network || 'whatsapp';
  networkLabel.append(select);

  const customLabel = createElement('label', 'item-field custom-network');
  customLabel.append(createElement('span', 'sr-only', 'Nombre de la red'));
  const customInput = document.createElement('input');
  customInput.name = 'custom_name';
  customInput.placeholder = 'Nombre de la red';
  customInput.setAttribute('aria-label', 'Nombre de la red');
  customInput.maxLength = 60;
  customInput.value = values.custom_name || '';
  customLabel.append(customInput);

  const valueLabel = createElement('label', 'item-field');
  valueLabel.append(createElement('span', 'sr-only', 'Usuario, teléfono o enlace'));
  const valueInput = document.createElement('input');
  valueInput.name = 'value';
  valueInput.placeholder = 'Usuario, teléfono o enlace';
  valueInput.setAttribute('aria-label', 'Usuario, teléfono o enlace');
  valueInput.maxLength = 255;
  valueInput.value = values.value || '';
  valueLabel.append(valueInput);

  const remove = createElement('button', 'remove', 'Eliminar');
  remove.type = 'button';
  remove.addEventListener('click', () => {
    item.remove();
    render();
  });

  const updateCustomVisibility = () => {
    customLabel.hidden = select.value !== 'other';
    render();
  };
  select.addEventListener('change', updateCustomVisibility);
  item.append(networkLabel, customLabel, valueLabel, remove);
  document.querySelector('#socials').append(item);
  customLabel.hidden = select.value !== 'other';
  render();
}

function getEntries(type) {
  return [...document.querySelectorAll(`#${type} .item`)].map((item) =>
    Object.fromEntries(
      [...item.querySelectorAll('input, textarea')].map((input) => [input.name, input.value.trim()])
    )
  );
}

function allEntries() {
  return Object.fromEntries(Object.keys(itemFields).map((type) => [type, getEntries(type)]));
}

function getSocials() {
  return [...document.querySelectorAll('#socials .social-item')].map((item) => ({
    network: item.querySelector('[name="network"]').value,
    custom_name: item.querySelector('[name="custom_name"]').value.trim(),
    value: item.querySelector('[name="value"]').value.trim(),
  }));
}

function emptyState(container, message = 'Sin registros todavía.') {
  container.replaceChildren(createElement('small', 'empty-state', message));
}

function textLine(tag, className, value) {
  return createElement(tag, className, value);
}

function entryHeader(year, heading) {
  const header = createElement('div', 'entry-header');
  header.append(
    createElement('span', 'entry-year', year || ''),
    createElement('strong', 'entry-title', heading || '')
  );
  return header;
}

function directLink(value) {
  const trimmed = value.trim();
  if (/^https?:\/\//i.test(trimmed)) return trimmed;
  if (/^www\./i.test(trimmed)) return `https://${trimmed}`;
  return null;
}

function socialHref(item) {
  const linked = directLink(item.value);
  if (linked) return linked;

  const value = item.value.trim();
  const username = value.replace(/^@/, '').replace(/^\/+|\/+$/g, '');
  if (!username) return null;

  if (item.network === 'whatsapp') {
    const phone = value.replace(/\D/g, '');
    return phone ? `https://wa.me/${phone}` : null;
  }

  const bases = {
    tiktok: 'https://www.tiktok.com/@',
    facebook: 'https://www.facebook.com/',
    linkedin: 'https://www.linkedin.com/in/',
    instagram: 'https://www.instagram.com/',
    youtube: 'https://www.youtube.com/@',
  };
  return bases[item.network] ? `${bases[item.network]}${username}` : null;
}

function cloneForPage(node) {
  const clone = node.cloneNode(true);
  if (clone.nodeType === Node.ELEMENT_NODE) {
    clone.removeAttribute('id');
    clone.querySelectorAll('[id]').forEach((element) => element.removeAttribute('id'));
  }
  return clone;
}

function textFragments(text, maxLength = 320) {
  const fragments = [];
  const paragraphs = text.split(/\n+/).map((part) => part.trim()).filter(Boolean);

  paragraphs.forEach((paragraph) => {
    if (paragraph.length <= maxLength) {
      fragments.push(paragraph);
      return;
    }

    const words = paragraph.split(/\s+/);
    let current = '';
    words.forEach((word) => {
      const candidate = current ? `${current} ${word}` : word;
      if (candidate.length > maxLength && current) {
        fragments.push(current);
        current = word;
      } else {
        current = candidate;
      }
    });
    if (current) fragments.push(current);
  });

  return fragments;
}

function paragraphAtoms(paragraph) {
  const fragments = textFragments(paragraph.textContent || '');
  return fragments.map((text) => {
    const clone = cloneForPage(paragraph);
    clone.textContent = text;
    return clone;
  });
}

function listAtoms(list) {
  return [...list.children].map((item) => {
    const clone = cloneForPage(list);
    clone.replaceChildren(cloneForPage(item));
    return clone;
  });
}

function asideBlocks() {
  const blocks = [];
  const children = [...cv.querySelector('aside').children];

  children.forEach((heading, index) => {
    if (heading.tagName !== 'H3') return;
    const atoms = [];
    for (let cursor = index + 1; cursor < children.length && children[cursor].tagName !== 'H3'; cursor += 1) {
      const child = children[cursor];
      if (child.tagName === 'P') {
        atoms.push(...paragraphAtoms(child));
      } else if (child.tagName === 'UL') {
        atoms.push(...listAtoms(child));
      } else {
        atoms.push(cloneForPage(child));
      }
    }

    const firstBlock = createElement('div', 'page-block');
    firstBlock.append(cloneForPage(heading));
    if (atoms.length) firstBlock.append(atoms[0]);
    blocks.push(firstBlock);

    atoms.slice(1).forEach((atom) => {
      const block = createElement('div', 'page-block');
      block.append(atom);
      blocks.push(block);
    });
  });
  return blocks;
}

function recordBlocks(entry, sectionHeading = null) {
  const blocks = [];
  const header = entry.querySelector('.entry-header');
  const detail = entry.querySelector('p');
  const fragments = detail ? paragraphAtoms(detail) : [];
  const firstEntry = createElement('div', 'entry');
  if (header) firstEntry.append(cloneForPage(header));
  if (fragments.length) firstEntry.append(fragments[0]);

  const firstBlock = createElement('div', 'page-block');
  if (sectionHeading) firstBlock.append(cloneForPage(sectionHeading));
  firstBlock.append(firstEntry);
  blocks.push(firstBlock);

  fragments.slice(1).forEach((fragment) => {
    const block = createElement('div', 'page-block');
    const continuation = createElement('div', 'entry entry-continuation');
    continuation.append(fragment);
    block.append(continuation);
    blocks.push(block);
  });

  return blocks;
}

function contentBlocks() {
  const blocks = [];
  const content = cv.querySelector('.content');
  const children = [...content.children];

  children.forEach((child, index) => {
    if (child.tagName !== 'H3') return;
    const records = children[index + 1];
    const entries = records ? [...records.children] : [];

    if (entries.length && entries[0].classList.contains('entry')) {
      entries.forEach((entry, entryIndex) => {
        blocks.push(...recordBlocks(entry, entryIndex === 0 ? child : null));
      });
    } else {
      const firstBlock = createElement('div', 'page-block');
      firstBlock.append(cloneForPage(child));
      entries.forEach((entry) => firstBlock.append(cloneForPage(entry)));
      blocks.push(firstBlock);
    }
  });

  return blocks;
}

function createPreviewPage(number) {
  const wrapper = createElement('div', 'preview-page');
  const label = createElement('span', 'page-label', `Página ${number}`);
  const page = document.createElement('article');
  page.className = [...cv.classList]
    .filter((className) => className !== 'cv-source')
    .concat('cv-page')
    .join(' ');
  page.setAttribute('aria-label', `Página ${number} del currículum`);
  page.setAttribute('style', cv.getAttribute('style') || '');

  const aside = document.createElement('aside');
  const content = createElement('div', 'content');
  page.append(aside, content);
  wrapper.append(label, page);
  pagesPreview.append(wrapper);

  return { wrapper, page, aside, content };
}

function paginate() {
  if (!pagesPreview.isConnected || pagesPreview.clientWidth < 100) return;

  pagesPreview.replaceChildren();
  const pages = [createPreviewPage(1)];
  const firstHeading = cv.querySelector('.content > .heading');
  if (firstHeading) pages[0].content.append(cloneForPage(firstHeading));

  const ensurePage = (index) => {
    while (!pages[index]) pages.push(createPreviewPage(pages.length + 1));
    return pages[index];
  };

  const placeBlocks = (blocks, columnName) => {
    let pageIndex = 0;
    blocks.forEach((block) => {
      let page = ensurePage(pageIndex);
      let column = page[columnName];
      column.append(block);
      const referenceWidth = cv.classList.contains('paper-a4') ? 793.7 : 816;
      const availableHeight = () => column.clientHeight
        * Math.max(0.96, Math.min(1, page.page.clientWidth / referenceWidth));
      const usedHeight = () => {
        const lastChild = column.lastElementChild;
        if (!lastChild) return 0;
        const columnBox = column.getBoundingClientRect();
        const childBox = lastChild.getBoundingClientRect();
        const paddingBottom = parseFloat(getComputedStyle(column).paddingBottom) || 0;
        return childBox.bottom - columnBox.top + paddingBottom;
      };

      if (usedHeight() > availableHeight() + 2 && column.children.length > 1) {
        block.remove();
        pageIndex += 1;
        page = ensurePage(pageIndex);
        column = page[columnName];
        column.append(block);
      }

      if (usedHeight() > availableHeight() + 2) {
        block.classList.add('page-block-oversize');
      }
    });
  };

  placeBlocks(asideBlocks(), 'aside');
  placeBlocks(contentBlocks(), 'content');

  const total = pages.length;
  pages.forEach((page, index) => {
    page.wrapper.querySelector('.page-label').textContent = `Página ${index + 1} de ${total}`;
    page.page.setAttribute('aria-label', `Página ${index + 1} de ${total} del currículum`);
  });
}

let paginationFrame = null;
function schedulePagination() {
  if (paginationFrame) cancelAnimationFrame(paginationFrame);
  paginationFrame = requestAnimationFrame(() => {
    paginationFrame = requestAnimationFrame(() => {
      paginationFrame = null;
      paginate();
    });
  });
}

function render() {
  const data = new FormData(form);
  cv.querySelectorAll('[data-out]').forEach((output) => {
    const value = String(data.get(output.dataset.out) || '').trim();
    output.textContent = value || output.dataset.empty || '';
    if (output.dataset.link === 'email' && value) {
      output.href = `mailto:${value}`;
    } else if (output.dataset.link === 'phone' && value) {
      output.href = `tel:${value.replace(/[^\d+]/g, '')}`;
    } else if (output.dataset.link) {
      output.removeAttribute('href');
    }
  });

  const accent = String(data.get('accent_color') || '#b91c1c');
  const accentEnabled = data.get('accent_enabled') === '1';
  const textColor = String(data.get('text_color') || '#172033');
  const fontFamily = String(data.get('font_family') || 'Arial');
  const paperSize = String(data.get('paper_size') || 'a4');
  const backgroundFit = String(data.get('background_fit') || 'cover');
  document.documentElement.style.setProperty('--accent', accent);
  cv.style.setProperty('--cv-accent', accentEnabled ? accent : '#475569');
  cv.style.setProperty('--cv-text', textColor);
  cv.style.setProperty('--cv-font', fontStacks[fontFamily] || fontStacks.Arial);
  cv.classList.toggle('no-accent', !accentEnabled);
  const sidebarBackground = data.get('sidebar_background') === '1';
  cv.classList.toggle('sidebar-plain', !sidebarBackground);
  cv.classList.toggle(
    'sidebar-accent',
    sidebarBackground && accentEnabled && data.get('sidebar_accent') === '1'
  );
  ['a4', 'letter', 'oficio'].forEach((size) => cv.classList.toggle(`paper-${size}`, paperSize === size));
  ['cover', 'contain', 'stretch'].forEach((fit) => cv.classList.toggle(`background-${fit}`, backgroundFit === fit));

  const socialsOutput = document.querySelector('#out-socials');
  const socialItems = getSocials().filter((item) => item.value);
  if (!socialItems.length) {
    emptyState(socialsOutput, 'Sin redes sociales.');
  } else {
    socialsOutput.replaceChildren(
      ...socialItems.map((item) => {
        const network = socialNetworks[item.network] || socialNetworks.other;
        const label = item.network === 'other' ? (item.custom_name || network.label) : network.label;
        const row = createElement('li', 'social-row');
        const icon = createElement('span', `social-icon social-${item.network}`, network.icon);
        icon.setAttribute('aria-hidden', 'true');
        const href = socialHref(item);
        const text = createElement(href ? 'a' : 'span', 'social-text', `${label}: ${item.value}`);
        if (href) {
          text.href = href;
          text.target = '_blank';
          text.rel = 'noopener noreferrer';
        }
        row.append(icon, text);
        return row;
      })
    );
  }

  const hobbies = document.querySelector('#out-hobbies');
  const hobbyItems = getEntries('hobbies').filter((item) => item.hobby);
  if (!hobbyItems.length) {
    emptyState(hobbies, 'Sin aficiones.');
  } else {
    hobbies.replaceChildren(...hobbyItems.map((item) => textLine('li', '', item.hobby)));
  }

  const skills = document.querySelector('#out-skills');
  const skillItems = getEntries('skills').filter((item) => item.software);
  if (!skillItems.length) {
    emptyState(skills);
  } else {
    skills.replaceChildren(...skillItems.map((item) => textLine('li', '', item.software)));
  }

  const experience = document.querySelector('#out-experience');
  const experienceItems = getEntries('experience')
    .filter((item) => Object.values(item).some(Boolean))
    .sort((a, b) => Number(b.year || 0) - Number(a.year || 0));
  if (!experienceItems.length) {
    emptyState(experience);
  } else {
    experience.replaceChildren(
      ...experienceItems.map((item) => {
        const entry = createElement('div', 'entry');
        const heading = [item.role, item.company].filter(Boolean).join(' — ');
        entry.append(entryHeader(item.year, heading));
        if (item.description) entry.append(textLine('p', '', item.description));
        return entry;
      })
    );
  }

  const education = document.querySelector('#out-education');
  const educationItems = getEntries('education').filter((item) => Object.values(item).some(Boolean));
  if (!educationItems.length) {
    emptyState(education);
  } else {
    education.replaceChildren(
      ...educationItems.map((item) => {
        const entry = createElement('div', 'entry');
        const qualification = [item.level, item.program].filter(Boolean).join(': ');
        const heading = [qualification, item.institution].filter(Boolean).join(' — ');
        entry.append(entryHeader(item.year, heading));
        return entry;
      })
    );
  }

  const extra = document.querySelector('#out-extra');
  const extraItems = getEntries('extra').filter((item) => Object.values(item).some(Boolean));
  if (!extraItems.length) {
    emptyState(extra);
  } else {
    extra.replaceChildren(
      ...extraItems.map((item) => {
        const entry = createElement('div', 'entry');
        const heading = [item.category, item.title].filter(Boolean).join(' — ');
        entry.append(entryHeader(item.year, heading));
        if (item.description) entry.append(textLine('p', '', item.description));
        return entry;
      })
    );
  }

  entriesInput.value = JSON.stringify(allEntries());
  socialsInput.value = JSON.stringify(getSocials());
  schedulePagination();
}

document.querySelectorAll('[data-add]').forEach((button) => {
  button.addEventListener('click', () => addItem(button.dataset.add));
});
document.querySelector('#add-social').addEventListener('click', () => addSocial());

form.addEventListener('input', render);
form.addEventListener('submit', () => {
  entriesInput.value = JSON.stringify(allEntries());
  socialsInput.value = JSON.stringify(getSocials());
});

form.addEventListener('change', (event) => {
  const file = event.target.files?.[0];
  if (!file) {
    render();
    return;
  }

  if (event.target.name === 'photo') {
    if (photoObjectUrl) URL.revokeObjectURL(photoObjectUrl);
    photoObjectUrl = URL.createObjectURL(file);
    const image = document.querySelector('#photo');
    image.src = photoObjectUrl;
    image.hidden = false;
  }

  if (event.target.name === 'background') {
    if (backgroundObjectUrl) URL.revokeObjectURL(backgroundObjectUrl);
    backgroundObjectUrl = URL.createObjectURL(file);
    cv.style.backgroundImage = `url("${backgroundObjectUrl}")`;
    cv.style.setProperty('--cv-background-image', `url("${backgroundObjectUrl}")`);
  }
  render();
});

document.querySelector('#print-button').addEventListener('click', () => {
  paginate();
  requestAnimationFrame(() => window.print());
});

Object.entries(INITIAL_DATA.entries || {}).forEach(([type, items]) => {
  if (!Array.isArray(items)) return;
  items.forEach((item) => addItem(type, item));
});
(INITIAL_DATA.socials || []).forEach((social) => addSocial(social));

if (INITIAL_DATA.curriculum?.background_path) {
  cv.style.backgroundImage = `url("${INITIAL_DATA.curriculum.background_path}")`;
  cv.style.setProperty(
    '--cv-background-image',
    `url("${INITIAL_DATA.curriculum.background_path}")`
  );
}

window.addEventListener('beforeunload', () => {
  if (photoObjectUrl) URL.revokeObjectURL(photoObjectUrl);
  if (backgroundObjectUrl) URL.revokeObjectURL(backgroundObjectUrl);
});
window.addEventListener('resize', schedulePagination);
window.addEventListener('beforeprint', paginate);

render();
