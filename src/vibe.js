const API_URL =
  "https://kitsu.app/api/edge/anime?sort=-userCount&page[limit]=20&include=categories";

const searchInput = document.querySelector("#search-input");
const auraButtons = document.querySelector("#aura-buttons");
const loadingMessage = document.querySelector("#loading-message");
const errorBox = document.querySelector("#error-box");
const errorMessage = document.querySelector("#error-message");
const retryButton = document.querySelector("#retry-button");
const sampleButton = document.querySelector("#sample-button");
const resultInfo = document.querySelector("#result-info");
const mediaList = document.querySelector("#media-list");

let animeData = [];
let activeAura = "all";

// Data cadangan, hanya dipakai jika pengguna menekan tombolnya
const sampleData = [
  { title: "Contoh: Pelari Kilat", episodes: 12, score: 81, genres: [{ name: "Sports" }] },
  { title: "Contoh: Surat Musim Gugur", episodes: 11, score: 84, genres: [{ name: "Drama" }] },
  { title: "Contoh: Pengembara Panjang", episodes: 64, score: 87, genres: [{ name: "Adventure" }] },
];

const hasGenre = (anime, names) =>
  (anime.genres ?? []).some((genre) => names.includes(genre.name));

// Aturan setiap Aura
const auraRules = {
  all: () => true,
  energy: (anime) => hasGenre(anime, ["Action", "Sports"]),
  melancholy: (anime) => hasGenre(anime, ["Drama"]),
  binge: (anime) => anime.episodes >= 24,
};

// Ubah bentuk data Kitsu menjadi bentuk sederhana
const formatAnime = ({ data, included = [] }) =>
  data.map(({ attributes, relationships }) => {
    const ids = (relationships.categories?.data ?? []).map((item) => item.id);
    const genres = included
      .filter((item) => item.type === "categories" && ids.includes(item.id))
      .map((item) => ({ name: item.attributes.title }));

    return {
      title: attributes.canonicalTitle,
      title_english: attributes.titles?.en,
      episodes: attributes.episodeCount,
      score: attributes.averageRating,
      image: attributes.posterImage?.small,
      genres,
    };
  });

const renderCards = (list) => {
  mediaList.innerHTML = list
    .map(({ title, episodes, score, genres = [], image }) => {
      return `
        <article class="overflow-hidden rounded-xl bg-white shadow">
          ${image
            ? `<img src="${image}" alt="Poster ${title}" loading="lazy" class="aspect-3/4 w-full object-cover">`
            : `<div class="aspect-3/4 bg-violet"></div>`}
          <div class="p-3">
            <h3 class="font-bold leading-snug">${title}</h3>
            <p class="mt-1 text-sm">Skor ${score ?? "-"}, ${episodes ?? "?"} episode</p>
            <p class="text-sm text-ink/60">${genres.slice(0, 3).map((g) => g.name).join(", ")}</p>
          </div>
        </article>`;
    })
    .join("");
};

// Search dan Aura digabung di satu tempat
const applyFilters = () => {
  const keyword = searchInput.value.trim().toLowerCase();
  const result = animeData.filter((anime) => {
    const titles = `${anime.title} ${anime.title_english ?? ""}`.toLowerCase();
    return titles.includes(keyword) && auraRules[activeAura](anime);
  });
  renderCards(result);
  resultInfo.textContent = result.length
    ? `${result.length} judul ditampilkan`
    : "Tidak ada judul yang cocok. Coba kata kunci atau Aura lain.";
};

// Fetch JSON, lempar error kalau status bukan 2xx
const fetchJSON = async (url, options = {}) => {
  const response = await fetch(url, { ...options, signal: AbortSignal.timeout(15000) });
  if (!response.ok) {
    throw new Error(`status ${response.status}`);
  }
  return response.json();
};

// Sumber 1: Kitsu (GET)
const fromKitsu = async () => formatAnime(await fetchJSON(API_URL));

// Sumber 2 (cadangan): AniList (GraphQL, memakai POST)
const fromAniList = async () => {
  const query = `{
    Page(perPage: 20) {
      media(type: ANIME, sort: POPULARITY_DESC, isAdult: false) {
        title { romaji english }
        episodes averageScore genres
        coverImage { large }
      }
    }
  }`;
  const { data } = await fetchJSON("https://graphql.anilist.co", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ query }),
  });
  return data.Page.media.map((item) => ({
    title: item.title.romaji,
    title_english: item.title.english,
    episodes: item.episodes,
    score: item.averageScore,
    image: item.coverImage.large,
    genres: item.genres.map((name) => ({ name })),
  }));
};

const getAnime = async () => {
  loadingMessage.textContent = "Memuat data anime...";
  errorBox.classList.add("hidden");
  resultInfo.textContent = "";
  retryButton.disabled = true;
  const failures = [];

  for (const [name, load] of [["Kitsu", fromKitsu], ["AniList", fromAniList]]) {
    try {
      animeData = await load();
      applyFilters();
      break;
    } catch (error) {
      console.error(name, error);
      failures.push(`${name}: ${error.message}`);
    }
  }

  if (failures.length === 2) {
    errorMessage.textContent = `Data gagal dimuat. ${failures.join("; ")}`;
    errorBox.classList.remove("hidden");
  }
  loadingMessage.textContent = "";
  retryButton.disabled = false;
};

// Event 1: input (real-time search)
searchInput.addEventListener("input", applyFilters);

// Event 2: click (tombol Aura)
auraButtons.addEventListener("click", (event) => {
  const button = event.target.closest("button");
  if (!button) return;
  activeAura = button.dataset.aura;
  auraButtons.querySelectorAll("button").forEach((item) => {
    item.setAttribute("aria-pressed", item === button);
  });
  applyFilters();
});

retryButton.addEventListener("click", getAnime);

sampleButton.addEventListener("click", () => {
  animeData = sampleData;
  errorBox.classList.add("hidden");
  applyFilters();
});

getAnime();