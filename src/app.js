(() => {
  const API_BASE_URL = (
    window.FLIPPLAY_CONFIG?.API_BASE_URL || "http://127.0.0.1:8000/api"
  ).replace(/\/+$/, "");

  const TOKEN_KEY = "flipplay_jwt_token";
  const USER_KEY = "flipplay_user";

  let currentUser = null;
  let editingMediaId = null;

  // Elements
  const mainHome = document.querySelector("#main-home");
  const viewLogin = document.querySelector("#view-login");
  const viewRegister = document.querySelector("#view-register");
  const viewStudio = document.querySelector("#view-studio");

  const navStudioItem = document.querySelector("#nav-studio-item");
  const mobileStudioItem = document.querySelector("#mobile-studio-item");
  const navUserBadge = document.querySelector("#nav-user-badge");
  const mobileUserBadge = document.querySelector("#mobile-user-badge");
  const navLogoutBtn = document.querySelector("#nav-logout-btn");
  const mobileLogoutBtn = document.querySelector("#mobile-logout-btn");
  const guestElements = document.querySelectorAll("[data-auth-guest]");
  const userElements = document.querySelectorAll("[data-auth-user]");

  // Login elements
  const loginForm = document.querySelector("#login-form");
  const loginAlert = document.querySelector("#login-alert");
  const loginSubmit = document.querySelector("#login-submit");

  // Register elements
  const registerForm = document.querySelector("#register-form");
  const registerAlert = document.querySelector("#register-alert");
  const registerSubmit = document.querySelector("#register-submit");

  // Catalog elements
  const catalogList = document.querySelector("#catalog-list");
  const catalogLoading = document.querySelector("#catalog-loading");
  const catalogStatus = document.querySelector("#catalog-status");
  const catalogError = document.querySelector("#catalog-error");
  const catalogRefreshBtn = document.querySelector("#catalog-refresh-btn");
  const checkProtectedBtn = document.querySelector("#check-protected-btn");

  // Studio elements
  const studioDenied = document.querySelector("#studio-denied");
  const studioDeniedMessage = document.querySelector("#studio-denied-message");
  const studioWorkspace = document.querySelector("#studio-workspace");
  const studioForm = document.querySelector("#studio-form");
  const studioFormTitle = document.querySelector("#studio-form-title");
  const studioCancelEdit = document.querySelector("#studio-cancel-edit");
  const studioAlert = document.querySelector("#studio-alert");
  const studioSuccess = document.querySelector("#studio-success");
  const studioSubmit = document.querySelector("#studio-submit");
  const studioLoading = document.querySelector("#studio-loading");
  const studioList = document.querySelector("#studio-list");
  const studioRefreshBtn = document.querySelector("#studio-refresh-btn");

  // Quiz elements
  const quizGuestNotice = document.querySelector("#quiz-guest-notice");
  const quizWorkspace = document.querySelector("#quiz-workspace");
  const quizScoreBadge = document.querySelector("#quiz-score-badge");
  const quizNewBtn = document.querySelector("#quiz-new-btn");
  const quizLoading = document.querySelector("#quiz-loading");
  const quizError = document.querySelector("#quiz-error");
  const quizCard = document.querySelector("#quiz-card");
  const quizSynopsis = document.querySelector("#quiz-synopsis");
  const quizChoices = document.querySelector("#quiz-choices");
  const quizResult = document.querySelector("#quiz-result");
  let activeQuizQuestionId = null;
  let activeQuizAnswered = false;

  const getToken = () => localStorage.getItem(TOKEN_KEY);

  const setSession = (token, user) => {
    if (token) {
      localStorage.setItem(TOKEN_KEY, token);
    } else {
      localStorage.removeItem(TOKEN_KEY);
    }
    if (user) {
      localStorage.setItem(USER_KEY, JSON.stringify(user));
    } else {
      localStorage.removeItem(USER_KEY);
    }
    currentUser = user || null;
    updateAuthUI();
  };

  const clearSession = () => {
    setSession(null, null);
  };

  const setHidden = (el, hidden) => {
    if (!el) return;
    el.classList.toggle("hidden", hidden);
  };

  const clearFieldErrors = (prefix) => {
    document
      .querySelectorAll(`[data-error-for^="${prefix}-"]`)
      .forEach((node) => {
        node.textContent = "";
        setHidden(node, true);
      });
  };

  const showFieldErrors = (prefix, errors = {}) => {
    Object.entries(errors).forEach(([field, messages]) => {
      const target = document.querySelector(`[data-error-for="${prefix}-${field}"]`);
      if (target && Array.isArray(messages) && messages.length > 0) {
        target.textContent = messages[0];
        setHidden(target, false);
      }
    });
  };

  const setButtonLoading = (button, isLoading, loadingText, defaultText) => {
    if (!button) return;
    button.disabled = isLoading;
    button.textContent = isLoading ? loadingText : defaultText;
  };

  const apiFetch = async (path, options = {}) => {
    const token = getToken();
    const headers = new Headers(options.headers || {});
    headers.set("Accept", "application/json");

    const isFormData = options.body instanceof FormData;
    if (!isFormData && options.body && !headers.has("Content-Type")) {
      headers.set("Content-Type", "application/json");
    }
    if (token) {
      headers.set("Authorization", `Bearer ${token}`);
    }

    const response = await fetch(`${API_BASE_URL}${path}`, {
      ...options,
      headers,
      signal: options.signal || AbortSignal.timeout(15000),
    });

    let data = null;
    const text = await response.text();
    if (text) {
      try {
        data = JSON.parse(text);
      } catch {
        data = { message: text };
      }
    }

    if (!response.ok) {
      const err = new Error(
        data?.message || `Permintaan gagal (status ${response.status}).`
      );
      err.status = response.status;
      err.data = data;
      throw err;
    }

    return data;
  };

  const updateAuthUI = () => {
    const isLoggedIn = Boolean(currentUser && getToken());
    const isCreator = isLoggedIn && currentUser.role === "creator";

    guestElements.forEach((el) => setHidden(el, isLoggedIn));
    userElements.forEach((el) => setHidden(el, !isLoggedIn));

    setHidden(navStudioItem, !isCreator);
    setHidden(mobileStudioItem, !isCreator);

    if (isLoggedIn) {
      const label = `${currentUser.name} (${currentUser.role})`;
      if (navUserBadge) navUserBadge.textContent = label;
      if (mobileUserBadge) mobileUserBadge.textContent = label;
    } else {
      if (navUserBadge) navUserBadge.textContent = "";
      if (mobileUserBadge) mobileUserBadge.textContent = "";
    }

    setHidden(quizGuestNotice, isLoggedIn);
    setHidden(quizWorkspace, !isLoggedIn);
    setHidden(quizScoreBadge, !isLoggedIn);
    if (!isLoggedIn) {
      activeQuizQuestionId = null;
      activeQuizAnswered = false;
      setHidden(quizCard, true);
      setHidden(quizError, true);
      setHidden(quizResult, true);
    }
  };

  const formatTypeLabel = (type) => {
    const map = {
      anime: "Anime",
      drama: "Drama",
      manga: "Manga",
      light_novel: "Light Novel",
    };
    return map[type] || type;
  };

  const createMediaCard = (item, { studioMode = false } = {}) => {
    const article = document.createElement("article");
    article.className = "flex flex-col overflow-hidden rounded-xl bg-white shadow";

    if (item.cover_url) {
      const img = document.createElement("img");
      img.src = item.cover_url;
      img.alt = `Cover ${item.title}`;
      img.loading = "lazy";
      img.className = "aspect-3/4 w-full object-cover bg-ink/5";
      article.appendChild(img);
    } else {
      const placeholder = document.createElement("div");
      placeholder.className =
        "flex aspect-3/4 items-end bg-violet p-4 text-white";
      const pTitle = document.createElement("p");
      pTitle.className = "font-display text-2xl font-extrabold leading-tight";
      pTitle.textContent = item.title;
      placeholder.appendChild(pTitle);
      article.appendChild(placeholder);
    }

    const body = document.createElement("div");
    body.className = "flex flex-1 flex-col p-4";

    const badge = document.createElement("span");
    badge.className =
      "inline-block w-fit rounded-full bg-paper px-2.5 py-0.5 text-xs font-bold text-violet";
    badge.textContent = formatTypeLabel(item.type);
    body.appendChild(badge);

    const title = document.createElement("h3");
    title.className = "mt-2 font-bold leading-snug";
    title.textContent = item.title;
    body.appendChild(title);

    const meta = document.createElement("p");
    meta.className = "mt-1 text-sm text-ink/70";
    meta.textContent = `${item.genre}${item.release_year ? ` • ${item.release_year}` : ""}`;
    body.appendChild(meta);

    if (item.cover_url) {
      const coverLink = document.createElement("a");
      coverLink.href = item.cover_url;
      coverLink.target = "_blank";
      coverLink.rel = "noopener noreferrer";
      coverLink.className =
        "mt-2 inline-block text-xs font-semibold text-violet hover:underline";
      coverLink.textContent = "Buka URL Cover";
      body.appendChild(coverLink);
    }

    if (studioMode) {
      const actions = document.createElement("div");
      actions.className = "mt-auto flex gap-2 pt-4";

      const editBtn = document.createElement("button");
      editBtn.type = "button";
      editBtn.className =
        "flex-1 cursor-pointer rounded-full border border-violet px-3 py-1.5 text-xs font-bold text-violet hover:bg-violet hover:text-white";
      editBtn.textContent = "Edit";
      editBtn.addEventListener("click", () => startEditMedia(item));

      const deleteBtn = document.createElement("button");
      deleteBtn.type = "button";
      deleteBtn.className =
        "flex-1 cursor-pointer rounded-full border border-coral px-3 py-1.5 text-xs font-bold text-coral hover:bg-coral hover:text-white disabled:opacity-50";
      deleteBtn.textContent = "Hapus";
      deleteBtn.addEventListener("click", () => deleteStudioMedia(item.id, deleteBtn));

      actions.append(editBtn, deleteBtn);
      body.appendChild(actions);
    }

    article.appendChild(body);
    return article;
  };

  const loadPublicCatalog = async () => {
    setHidden(catalogError, true);
    catalogLoading.textContent = "Memuat katalog FlipPlay...";
    setHidden(catalogLoading, false);

    try {
      const res = await apiFetch("/media");
      const items = Array.isArray(res?.data) ? res.data : [];
      catalogList.replaceChildren();

      if (items.length === 0) {
        const empty = document.createElement("p");
        empty.className = "col-span-full text-ink/70";
        empty.textContent =
          "Belum ada konten di katalog FlipPlay. Creator dapat menambahkannya lewat Creator Studio.";
        catalogList.appendChild(empty);
      } else {
        items.forEach((item) => {
          catalogList.appendChild(createMediaCard(item));
        });
      }
    } catch (err) {
      catalogError.textContent = `Gagal memuat katalog FlipPlay: ${err.message}`;
      setHidden(catalogError, false);
    } finally {
      setHidden(catalogLoading, true);
    }
  };

  const loadStudioMedia = async () => {
    setHidden(studioAlert, true);
    studioLoading.textContent = "Memuat konten studio...";
    setHidden(studioLoading, false);

    try {
      const res = await apiFetch("/studio/media");
      const items = Array.isArray(res?.data) ? res.data : [];
      studioList.replaceChildren();

      if (items.length === 0) {
        const empty = document.createElement("p");
        empty.className = "col-span-full rounded-xl bg-white p-6 text-ink/70 shadow";
        empty.textContent = "Kamu belum memiliki konten. Tambahkan konten pertama di formulir sebelah.";
        studioList.appendChild(empty);
      } else {
        items.forEach((item) => {
          studioList.appendChild(createMediaCard(item, { studioMode: true }));
        });
      }
    } catch (err) {
      studioAlert.textContent = `Gagal memuat konten studio (${err.status || "error"}): ${err.message}`;
      setHidden(studioAlert, false);
    } finally {
      setHidden(studioLoading, true);
    }
  };

  const resetStudioForm = () => {
    editingMediaId = null;
    studioForm.reset();
    clearFieldErrors("studio");
    studioFormTitle.textContent = "Tambah Konten Baru";
    studioSubmit.textContent = "Simpan Konten";
    setHidden(studioCancelEdit, true);
  };

  const startEditMedia = (item) => {
    editingMediaId = item.id;
    clearFieldErrors("studio");
    setHidden(studioAlert, true);
    setHidden(studioSuccess, true);

    studioForm.elements.title.value = item.title || "";
    studioForm.elements.type.value = item.type || "anime";
    studioForm.elements.genre.value = item.genre || "";
    studioForm.elements.release_year.value = item.release_year || "";
    studioForm.elements.cover.value = "";

    studioFormTitle.textContent = `Edit Konten: ${item.title}`;
    studioSubmit.textContent = "Perbarui Konten";
    setHidden(studioCancelEdit, false);
    studioForm.scrollIntoView({ behavior: "smooth", block: "nearest" });
  };

  const deleteStudioMedia = async (id, button) => {
    setButtonLoading(button, true, "Menghapus...", "Hapus");
    setHidden(studioAlert, true);
    setHidden(studioSuccess, true);

    try {
      await apiFetch(`/studio/media/${id}`, { method: "DELETE" });
      if (editingMediaId === id) {
        resetStudioForm();
      }
      studioSuccess.textContent = "Konten berhasil dihapus.";
      setHidden(studioSuccess, false);
      await Promise.all([loadStudioMedia(), loadPublicCatalog()]);
    } catch (err) {
      studioAlert.textContent = `Gagal menghapus konten (${err.status || "error"}): ${err.message}`;
      setHidden(studioAlert, false);
      setButtonLoading(button, false, "Menghapus...", "Hapus");
    }
  };

  const renderRoute = () => {
    const hash = window.location.hash || "#";

    setHidden(viewLogin, true);
    setHidden(viewRegister, true);
    setHidden(viewStudio, true);
    setHidden(mainHome, true);

    if (hash === "#login") {
      setHidden(viewLogin, false);
      return;
    }

    if (hash === "#register") {
      setHidden(viewRegister, false);
      return;
    }

    if (hash === "#studio") {
      setHidden(viewStudio, false);
      const isCreator = Boolean(currentUser && getToken() && currentUser.role === "creator");
      if (!isCreator) {
        setHidden(studioWorkspace, true);
        studioDeniedMessage.textContent = getToken()
          ? "403 Forbidden: Akun dengan role 'user' tidak memiliki akses ke Creator Studio."
          : "401 Unauthorized: Kamu harus login sebagai creator untuk membuka Creator Studio.";
        setHidden(studioDenied, false);
      } else {
        setHidden(studioDenied, true);
        setHidden(studioWorkspace, false);
        loadStudioMedia();
      }
      return;
    }

    setHidden(mainHome, false);
  };

  // Event Handlers
  loginForm?.addEventListener("submit", async (event) => {
    event.preventDefault();
    clearFieldErrors("login");
    setHidden(loginAlert, true);
    setButtonLoading(loginSubmit, true, "Memproses...", "Masuk");

    try {
      const formData = new FormData(loginForm);
      const payload = {
        email: formData.get("email"),
        password: formData.get("password"),
      };
      const data = await apiFetch("/login", {
        method: "POST",
        body: JSON.stringify(payload),
      });
      setSession(data.access_token, data.user);
      loginForm.reset();
      window.location.hash = data.user?.role === "creator" ? "#studio" : "#";
      await Promise.all([loadPublicCatalog(), loadQuizScore()]);
    } catch (err) {
      if (err.status === 422 && err.data?.errors) {
        showFieldErrors("login", err.data.errors);
      }
      loginAlert.textContent = err.message;
      setHidden(loginAlert, false);
    } finally {
      setButtonLoading(loginSubmit, false, "Memproses...", "Masuk");
    }
  });

  registerForm?.addEventListener("submit", async (event) => {
    event.preventDefault();
    clearFieldErrors("register");
    setHidden(registerAlert, true);
    setButtonLoading(registerSubmit, true, "Mendaftar...", "Daftar");

    try {
      const formData = new FormData(registerForm);
      const payload = {
        name: formData.get("name"),
        email: formData.get("email"),
        password: formData.get("password"),
        password_confirmation: formData.get("password_confirmation"),
      };
      const data = await apiFetch("/register", {
        method: "POST",
        body: JSON.stringify(payload),
      });
      setSession(data.access_token, data.user);
      registerForm.reset();
      window.location.hash = "#";
      await Promise.all([loadPublicCatalog(), loadQuizScore()]);
    } catch (err) {
      if (err.status === 422 && err.data?.errors) {
        showFieldErrors("register", err.data.errors);
      }
      registerAlert.textContent = err.message;
      setHidden(registerAlert, false);
    } finally {
      setButtonLoading(registerSubmit, false, "Mendaftar...", "Daftar");
    }
  });

  const handleLogout = async () => {
    const token = getToken();
    try {
      if (token) {
        await apiFetch("/logout", { method: "POST" });
      }
    } catch {
      // Tetap hapus token lokal meskipun token sudah kedaluwarsa di server
    } finally {
      clearSession();
      resetStudioForm();
      setHidden(catalogStatus, true);
      window.location.hash = "#";
      renderRoute();
    }
  };

  navLogoutBtn?.addEventListener("click", handleLogout);
  mobileLogoutBtn?.addEventListener("click", handleLogout);

  studioCancelEdit?.addEventListener("click", resetStudioForm);
  studioRefreshBtn?.addEventListener("click", loadStudioMedia);
  catalogRefreshBtn?.addEventListener("click", loadPublicCatalog);

  checkProtectedBtn?.addEventListener("click", async () => {
    setButtonLoading(
      checkProtectedBtn,
      true,
      "Memeriksa...",
      "Uji Endpoint Terlindungi (/api/me)"
    );
    setHidden(catalogStatus, true);
    setHidden(catalogError, true);

    try {
      const res = await apiFetch("/me");
      const user = res?.data;
      catalogStatus.textContent = `200 OK — Login sebagai ${user?.name} (${user?.email}, role: ${user?.role}).`;
      setHidden(catalogStatus, false);
    } catch (err) {
      catalogError.textContent = `${err.status || "Error"} — Akses ditolak: ${err.message}`;
      setHidden(catalogError, false);
    } finally {
      setButtonLoading(
        checkProtectedBtn,
        false,
        "Memeriksa...",
        "Uji Endpoint Terlindungi (/api/me)"
      );
    }
  });

  studioForm?.addEventListener("submit", async (event) => {
    event.preventDefault();
    clearFieldErrors("studio");
    setHidden(studioAlert, true);
    setHidden(studioSuccess, true);

    const isEditing = Boolean(editingMediaId);
    const defaultLabel = isEditing ? "Perbarui Konten" : "Simpan Konten";
    setButtonLoading(studioSubmit, true, "Mengunggah...", defaultLabel);

    try {
      const formData = new FormData(studioForm);
      if (!formData.get("release_year")) {
        formData.delete("release_year");
      }
      const coverFile = formData.get("cover");
      if (!(coverFile instanceof File) || coverFile.size === 0) {
        formData.delete("cover");
      }

      if (isEditing) {
        formData.append("_method", "PATCH");
        await apiFetch(`/studio/media/${editingMediaId}`, {
          method: "POST",
          body: formData,
        });
        studioSuccess.textContent = "Konten berhasil diperbarui.";
      } else {
        await apiFetch("/studio/media", {
          method: "POST",
          body: formData,
        });
        studioSuccess.textContent = "Konten baru berhasil ditambahkan dan tampil di katalog.";
      }

      resetStudioForm();
      setHidden(studioSuccess, false);
      await Promise.all([loadStudioMedia(), loadPublicCatalog()]);
    } catch (err) {
      if (err.status === 422 && err.data?.errors) {
        showFieldErrors("studio", err.data.errors);
      }
      studioAlert.textContent = `${err.status ? `(${err.status}) ` : ""}${err.message}`;
      setHidden(studioAlert, false);
    } finally {
      const finalLabel = editingMediaId ? "Perbarui Konten" : "Simpan Konten";
      setButtonLoading(studioSubmit, false, "Mengunggah...", finalLabel);
    }
  });

  const loadQuizScore = async () => {
    if (!getToken()) return;
    try {
      const res = await apiFetch("/quiz/score");
      const score = res?.data?.score ?? 0;
      if (quizScoreBadge) {
        quizScoreBadge.textContent = `Skor: ${score}`;
      }
    } catch {
      // Abaikan jika sesi belum aktif
    }
  };

  const submitQuizAnswer = async (mediaId) => {
    if (!activeQuizQuestionId || activeQuizAnswered) return;
    setHidden(quizError, true);
    quizLoading.textContent = "Memeriksa jawaban...";
    setHidden(quizLoading, false);

    const buttons = quizChoices.querySelectorAll("button");
    buttons.forEach((btn) => {
      btn.disabled = true;
    });

    try {
      const res = await apiFetch(`/quiz/questions/${activeQuizQuestionId}/answer`, {
        method: "POST",
        body: JSON.stringify({ media_id: mediaId }),
      });
      const data = res?.data;
      activeQuizAnswered = true;

      if (quizScoreBadge && typeof data?.score === "number") {
        quizScoreBadge.textContent = `Skor: ${data.score}`;
      }

      quizResult.className = data?.is_correct
        ? "rounded-xl border-2 border-violet bg-white p-4 text-sm font-bold text-violet"
        : "rounded-xl border-2 border-coral bg-white p-4 text-sm font-bold text-coral";
      quizResult.textContent = data?.is_correct
        ? `Benar! Judul yang benar: ${data.correct_title}`
        : `Salah! Judul yang benar: ${data?.correct_title ?? "-"}`;
      setHidden(quizResult, false);
    } catch (err) {
      quizError.textContent = err.message;
      setHidden(quizError, false);
      if (err.status !== 409) {
        buttons.forEach((btn) => {
          btn.disabled = false;
        });
      } else {
        activeQuizAnswered = true;
      }
    } finally {
      setHidden(quizLoading, true);
    }
  };

  const loadNewQuizQuestion = async () => {
    setHidden(quizError, true);
    setHidden(quizResult, true);
    quizLoading.textContent = "Mengambil soal baru...";
    setHidden(quizLoading, false);
    setButtonLoading(quizNewBtn, true, "Memuat...", "Ambil Soal Baru");

    try {
      const res = await apiFetch("/quiz/question", { method: "POST" });
      const data = res?.data;
      activeQuizQuestionId = data?.id ?? null;
      activeQuizAnswered = false;

      quizSynopsis.textContent = data?.synopsis || "";
      quizChoices.replaceChildren();

      (data?.choices || []).forEach((choice) => {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className =
          "cursor-pointer rounded-xl border border-ink/20 bg-white p-4 text-left font-bold hover:border-violet hover:text-violet disabled:cursor-not-allowed disabled:opacity-60";
        btn.textContent = choice.title;
        btn.addEventListener("click", () => submitQuizAnswer(choice.id));
        quizChoices.appendChild(btn);
      });

      setHidden(quizCard, false);
    } catch (err) {
      quizError.textContent = err.message;
      setHidden(quizError, false);
    } finally {
      setHidden(quizLoading, true);
      setButtonLoading(quizNewBtn, false, "Memuat...", "Ambil Soal Baru");
    }
  };

  quizNewBtn?.addEventListener("click", loadNewQuizQuestion);

  window.addEventListener("hashchange", renderRoute);

  // Init
  const init = async () => {
    const savedUser = localStorage.getItem(USER_KEY);
    if (savedUser && getToken()) {
      try {
        currentUser = JSON.parse(savedUser);
      } catch {
        currentUser = null;
      }
    }
    updateAuthUI();

    if (getToken()) {
      try {
        const res = await apiFetch("/me");
        if (res?.data) {
          setSession(getToken(), res.data);
        }
      } catch {
        clearSession();
      }
    }

    renderRoute();
    loadPublicCatalog();
    loadQuizScore();
  };

  init();
})();
