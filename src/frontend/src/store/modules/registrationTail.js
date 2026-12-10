import Vue from "vue"

import { RegistrationTailService } from "@/services/RegistrationTailService.js"

export const namespaced = true

export const state = {
  service: new RegistrationTailService(),
  registrationTail: [],
  isWizardShown: false,
}
export const mutations = {
  SET_REGISTRATION_TAIL(state, registrationTail) {
    state.registrationTail = registrationTail
  },
  SET_IS_WIZARD_SHOWN(state, param) {
    state.isWizardShown = param
  },
}
export const actions = {
  getRegistrationTail({ commit }) {
    return new Promise((resolve, reject) => {
      state.service
        .getRegistrationTail()
        .then((registrationTail) => {
          commit("SET_REGISTRATION_TAIL", registrationTail)
          resolve(registrationTail)
        })
        .catch((e) => {
          reject(e)
        })
    })
  },
}

export const getters = {
  getTail: (state) => state.registrationTail,
  // Steps still to do whose component this frontend can render.
  getPendingSteps: (state) =>
    (Array.isArray(state.registrationTail)
      ? state.registrationTail
      : []
    ).filter(
      (step) =>
        step.adjusted === false && !!Vue.options.components[step.component],
    ),
  getIsWizardShown: (state) => state.isWizardShown,
}
