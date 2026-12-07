import WhatsappContactRepository from "../repositories/WhatsappContactRepository.js"

export class WhatsappContactService {
  async listContacts(params = {}) {
    const { data } = await WhatsappContactRepository.list(params)
    return data
  }

  async getStats() {
    const { data } = await WhatsappContactRepository.stats()
    return data.data
  }

  async bulkConsent(action, personIds, consentNote) {
    const { data } = await WhatsappContactRepository.bulk({
      action,
      person_ids: personIds,
      consent_note: consentNote || null,
    })
    return data.data
  }

  async getContact(personId) {
    const { data } = await WhatsappContactRepository.show(personId)
    return data.data
  }

  async optIn(personId, consentNote) {
    const { data } = await WhatsappContactRepository.optIn(personId, {
      consent_note: consentNote,
    })
    return data.data
  }

  async optOut(personId, consentNote) {
    const { data } = await WhatsappContactRepository.optOut(personId, {
      consent_note: consentNote || null,
    })
    return data.data
  }
}
