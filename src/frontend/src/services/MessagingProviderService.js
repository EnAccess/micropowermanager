import { ErrorHandler } from "@/Helpers/ErrorHandler.js"
import MessagingProviderRepository from "@/repositories/MessagingProviderRepository.js"

export class MessagingProviderService {
  constructor() {
    this.repository = MessagingProviderRepository
    this.providers = []
  }

  async list() {
    try {
      const { data, status, error } = await this.repository.list()
      if (status !== 200) throw new ErrorHandler(error, "http", status)
      this.providers = data.data.map((provider) => ({
        slug: provider.slug,
        displayName: provider.display_name,
        channel: provider.channel,
        isActive: provider.is_active,
      }))
      return this.providers
    } catch (e) {
      const errorMessage = e.response?.data?.message || e.message
      throw new ErrorHandler(errorMessage, "http")
    }
  }
}
