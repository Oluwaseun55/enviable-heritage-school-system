import React from 'react';
import { createRoot } from 'react-dom/client';
import QRCode from 'qrcode';
import '../css/app.css';

window.QRCode = QRCode;

function setupPremiumActions() {
    const existing = document.getElementById('premium-modal');
    if (!existing) {
        document.body.insertAdjacentHTML('beforeend', `
            <div id="premium-modal" class="premium-modal" role="dialog" aria-modal="true" aria-labelledby="premium-modal-title" hidden>
                <div class="premium-modal-backdrop" data-premium-close></div>
                <div class="premium-modal-card">
                    <div class="premium-modal-icon" aria-hidden="true">!</div>
                    <h2 id="premium-modal-title">Please confirm</h2>
                    <p id="premium-modal-message"></p>
                    <div class="premium-modal-actions">
                        <button type="button" class="premium-modal-cancel" data-premium-close>Cancel</button>
                        <button type="button" class="premium-modal-confirm">Continue</button>
                    </div>
                </div>
            </div>
            <div id="premium-toast-region" class="premium-toast-region" aria-live="polite" aria-atomic="true"></div>
        `);
    }

    const modal = document.getElementById('premium-modal');
    const message = document.getElementById('premium-modal-message');
    const confirm = modal.querySelector('.premium-modal-confirm');
    let pendingForm = null;

    const closeModal = () => {
        modal.hidden = true;
        pendingForm = null;
        document.body.classList.remove('premium-modal-open');
    };

    modal.querySelectorAll('[data-premium-close]').forEach((item) => item.addEventListener('click', closeModal));
    document.querySelectorAll('form[onsubmit]').forEach((form) => {
        const inline = form.getAttribute('onsubmit') || '';
        const match = inline.match(/confirm\((['"])(.*?)\1\)/);
        if (!match) return;
        form.dataset.confirmMessage = match[2];
        form.removeAttribute('onsubmit');
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                form.dataset.confirmed = 'false';
                return;
            }
            event.preventDefault();
            pendingForm = form;
            message.textContent = form.dataset.confirmMessage;
            modal.hidden = false;
            document.body.classList.add('premium-modal-open');
            confirm.focus();
        });
    });

    confirm.addEventListener('click', () => {
        if (!pendingForm) return;
        pendingForm.dataset.confirmed = 'true';
        const form = pendingForm;
        closeModal();
        form.requestSubmit ? form.requestSubmit() : form.submit();
    }, { once: false });

    const region = document.getElementById('premium-toast-region');
    const showToast = (text, type) => {
        if (!text) return;
        const toast = document.createElement('div');
        toast.className = 'premium-toast ' + type;
        toast.innerHTML = '<strong>' + (type === 'error' ? 'Action needed' : 'Update complete') + '</strong><span></span>';
        toast.querySelector('span').textContent = text;
        region.appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('visible'));
        setTimeout(() => {
            toast.classList.remove('visible');
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    };

    document.querySelectorAll('.success').forEach((item) => showToast(item.textContent.trim(), 'success'));
    document.querySelectorAll('.form-error').forEach((item) => showToast(item.textContent.trim(), 'error'));
}

setupPremiumActions();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

function setupNetworkStatus() {
    const indicator = document.createElement('div');
    indicator.className = 'network-status';
    indicator.setAttribute('role', 'status');
    indicator.setAttribute('aria-live', 'polite');
    const update = () => {
        indicator.hidden = navigator.onLine;
        indicator.textContent = navigator.onLine ? '' : 'Network unavailable — use the local school server connection';
    };
    window.addEventListener('online', update);
    window.addEventListener('offline', update);
    document.body.appendChild(indicator);
    update();
}

setupNetworkStatus();

function addPasswordVisibilityControls() {
    document.querySelectorAll('input[type="password"]:not([data-password-wrapped])').forEach((input) => {
        input.dataset.passwordWrapped = 'true';
        input.insertAdjacentHTML('afterend', '<button type="button" class="password-toggle" aria-label="Show password" aria-pressed="false">Show</button>');
        const button = input.nextElementSibling;
        button.addEventListener('click', () => {
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            button.textContent = visible ? 'Show' : 'Hide';
            button.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
            button.setAttribute('aria-pressed', visible ? 'false' : 'true');
        });
    });
}

addPasswordVisibilityControls();
new MutationObserver(addPasswordVisibilityControls).observe(document.documentElement, { childList: true, subtree: true });

function setupAcademicTabs() {
    const admin = document.querySelector('.cbt-admin');
    if (!admin) return;

    const sections = Array.from(admin.querySelectorAll('[data-academic-section]'));
    const links = Array.from(admin.querySelectorAll('[data-academic-link]'));
    if (!sections.length) return;

    const showAcademicSection = (name, updateHash = true) => {
        sections.forEach((section) => {
            section.hidden = section.dataset.academicSection !== name;
        });
        links.forEach((link) => {
            const active = link.dataset.academicLink === name;
            link.classList.toggle('active', active);
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });
        if (updateHash) history.replaceState(null, '', '#' + name);
    };

    links.forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            showAcademicSection(link.dataset.academicLink);
            const section = document.getElementById(link.dataset.academicLink);
            if (section) section.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    const validNames = sections.map((section) => section.dataset.academicSection);
    const initial = validNames.includes(location.hash.slice(1)) ? location.hash.slice(1) : 'classes';
    showAcademicSection(initial, false);
}

setupAcademicTabs();

function setupSubjectSelector() {
    const stageSelect = document.querySelector('[data-subject-stage]');
    const subjectSelect = document.querySelector('[data-subject-select]');
    if (!stageSelect || !subjectSelect) return;

    const subjects = {
        'Creche': ['Early Numeracy', 'Rhymes and Stories', 'Creative Play', 'Social and Motor Development'],
        'Nursery': ['English Language', 'Mathematics', 'Basic Science', 'Social Studies', 'Civic Education', 'Cultural and Creative Arts', 'Physical and Health Education', 'Letter and Word Recognition'],
        'Primary': ['English Language', 'Mathematics', 'Basic Science and Technology', 'Social Studies', 'Civic Education', 'Computer Studies', 'Cultural and Creative Arts', 'Physical and Health Education', 'Home Economics', 'Agricultural Science', 'Christian Religious Studies', 'Islamic Religious Studies', 'Yoruba Language', 'French Language'],
        'Junior Secondary': ['English Language', 'Mathematics', 'Basic Science', 'Basic Technology', 'Social Studies', 'Civic Education', 'Business Studies', 'Agricultural Science', 'Home Economics', 'Physical and Health Education', 'Computer Studies', 'Cultural and Creative Arts', 'Christian Religious Studies', 'Islamic Religious Studies', 'Yoruba Language', 'French Language', 'Security Education'],
        'Senior Secondary': ['English Language', 'Mathematics', 'Civic Education', 'Physics', 'Chemistry', 'Biology', 'Further Mathematics', 'Economics', 'Government', 'Geography', 'Literature in English', 'Financial Accounting', 'Commerce', 'Agricultural Science', 'Computer Studies', 'Marketing', 'Data Processing', 'Technical Drawing', 'Food and Nutrition', 'Christian Religious Studies', 'Islamic Religious Studies', 'Yoruba Language', 'French Language', 'History']
    };

    const populate = () => {
        const list = subjects[stageSelect.value] || [];
        subjectSelect.innerHTML = '<option value="">Select a subject</option>' + list.map((name) =>
            '<option value="' + name + '">' + name + '</option>'
        ).join('');
    };

    stageSelect.addEventListener('change', populate);
    populate();
}

setupSubjectSelector();

function Home() {
    const data = window.EH_PUBLIC_DATA || {};
    return (
        <div>
            <section className="hero">
                <div className="hero-orb orb-one"></div>
                <div className="hero-orb orb-two"></div>
                <div className="hero-content">
                    <div className="hero-kicker"><span></span> Admissions and excellence</div>
                    <p className="eyebrow">Welcome to</p>
                    <h1>{data.schoolName}</h1>
                    <p className="hero-motto">{data.motto}</p>
                    <div className="hero-actions">
                        <a className="button primary" href="/student/login">Student Login</a>
                        <a className="button light" href="/parent/login">Parent Login</a>
                        <a className="button outline" href="/staff/login">Staff Login</a>
                    </div>
                </div>
                <div className="hero-panel">
                    <span className="hero-panel-label">A Week at Enviable Heritage</span>
                    <div className="week-grid">
                        {Object.values(data.week || {}).map((item) => (
                            <div key={item.day} style={{ animationDelay: `${Object.values(data.week || {}).indexOf(item) * 90}ms` }}><strong>{item.day.slice(0, 3)}</strong><span>{item.activity || 'Learning'}</span></div>
                        ))}
                    </div>
                </div>
            </section>
            <section className="school-stats" aria-label="School highlights">
                <div><strong>Creche</strong><span>Safe early discovery</span></div>
                <div><strong>Nursery</strong><span>Confident beginnings</span></div>
                <div><strong>Primary</strong><span>Strong foundations</span></div>
                <div><strong>Secondary</strong><span>JSS 1–3 and SS 1–3</span></div>
            </section>
            <section className="quick-cards">
                <a href="/admissions" className="quick-card-one"><span>01</span><h2>Admissions</h2><p>Find out how to join our school community.</p><b>Explore admissions →</b></a>
                <a href="/academics" className="quick-card-two"><span>02</span><h2>Academics</h2><p>Discover our junior and senior programmes.</p><b>View programmes →</b></a>
                <a href="/student-life" className="quick-card-three"><span>03</span><h2>Student Life</h2><p>Explore activities, leadership and sports.</p><b>Discover school life →</b></a>
            </section>
            <section className="home-section">
                <div>
                    <p className="eyebrow">From the Proprietor</p>
                    <h2>A community of excellence</h2>
                    <p>{data.speech}</p>
                    <a className="text-link" href="/proprietor-speech">Read the full message</a>
                </div>
                <div className="proprietor-placeholder">
                    {data.proprietorPhoto
                        ? <img src={data.proprietorPhoto} alt="Proprietor of Enviable Heritage College" />
                        : <span>EH</span>}
                </div>
            </section>
            <section className="home-section news-section">
                <div className="section-heading"><div><p className="eyebrow">Latest updates</p><h2>News and Events</h2></div><a className="text-link" href="/news">View all</a></div>
                <div className="card-grid">
                    {(data.news || []).slice(0,3).map(post => (
                        <article className="info-card" key={post.id}>
                            <p className="card-date">{post.published_at ? new Date(post.published_at).toLocaleDateString() : ''}</p>
                            <h3>{post.title}</h3>
                            <p>{post.summary}</p>
                        </article>
                    ))}
                    {(!data.news || data.news.length === 0) && <article className="info-card"><h3>Welcome to Enviable Heritage College</h3><p>School news and announcements will appear here.</p></article>}
                </div>
            </section>
        </div>
    );
}

const mount = document.getElementById('home-react');
if (mount) createRoot(mount).render(<Home />);
