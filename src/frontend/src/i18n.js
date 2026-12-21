import Vue from "vue"
import VueI18n from "vue-i18n"

import ar from "../src/assets/locales/ar.json"
import bu from "../src/assets/locales/bu.json"
import en from "../src/assets/locales/en.json"
import fr from "../src/assets/locales/fr.json"
import pt from "../src/assets/locales/pt.json"

Vue.use(VueI18n)

// Names are in the language itself so users can find theirs whatever the current locale.
export const languages = [
  { code: "ar", name: "العربية", messages: ar },
  { code: "bu", name: "မြန်မာ", messages: bu },
  { code: "en", name: "English", messages: en },
  { code: "fr", name: "Français", messages: fr },
  { code: "pt", name: "Português", messages: pt },
]

const STORAGE_KEY = "lang"

const i18n = new VueI18n({
  locale: localStorage.getItem(STORAGE_KEY) || "en",
  fallbackLocale: "en",
  messages: Object.fromEntries(
    languages.map((language) => [language.code, language.messages]),
  ),
})

// For the signed-out pages, which have no company settings to take the
// language from: remember the visitor's choice across reloads.
export function setLanguage(code) {
  i18n.locale = code
  localStorage.setItem(STORAGE_KEY, code)
}

export default i18n
