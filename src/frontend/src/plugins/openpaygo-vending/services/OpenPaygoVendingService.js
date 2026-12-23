import OpenPaygoVendingRepository from "../repositories/OpenPaygoVendingRepository.js"

import { ErrorHandler } from "@/Helpers/ErrorHandler.js"
import { convertObjectKeysToSnakeCase } from "@/Helpers/Utils.js"

export class OpenPaygoVendingService {
  constructor() {
    this.repository = OpenPaygoVendingRepository
  }

  async getStatus() {
    return this.request(() => this.repository.status())
  }

  async importKeys(file, { manufacturerId, applianceId } = {}) {
    const formData = new FormData()
    formData.append("csv", file)
    if (manufacturerId) formData.append("manufacturer_id", manufacturerId)
    if (applianceId) formData.append("appliance_id", applianceId)

    return this.request(() => this.repository.importKeys(formData))
  }

  async registerDevice(registration) {
    return this.request(() =>
      this.repository.registerDevice(
        convertObjectKeysToSnakeCase(registration),
      ),
    )
  }

  async downloadKeyTemplate() {
    try {
      return await this.repository.keyTemplate()
    } catch (e) {
      return new ErrorHandler(e.message, "http", e.response?.status)
    }
  }

  async request(call) {
    try {
      const { data } = await call()
      return data.data
    } catch (e) {
      const validationErrors = e.response?.data?.errors
      const message = validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : e.response?.data?.message || e.message

      return new ErrorHandler(message, "http", e.response?.status)
    }
  }
}
