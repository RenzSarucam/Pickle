<button type="button" class="icon-button theme-button" aria-label="Toggle light and dark theme"
    x-data="{ theme: document.documentElement.dataset.theme }"
    @pickle-theme-changed.document="theme = document.documentElement.dataset.theme"
    :aria-label="theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
    :title="theme === 'dark' ? 'Dark mode' : 'Light mode'"
    @click="const nextTheme=document.documentElement.dataset.theme==='dark'?'light':'dark';document.documentElement.dataset.theme=nextTheme;localStorage.setItem('pickle-theme',nextTheme);document.dispatchEvent(new CustomEvent('pickle-theme-changed'));$wire.saveTheme(nextTheme)">
    <span x-show="theme === 'dark'" x-cloak><x-icon name="moon"/></span>
    <span x-show="theme === 'light'" x-cloak><x-icon name="sun"/></span>
</button>
