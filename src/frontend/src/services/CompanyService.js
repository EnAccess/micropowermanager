import { ErrorHandler, toRequestError } from "@/Helpers/ErrorHandler.js"
import CompanyRepository from "@/repositories/CompanyRepository.js"

export class CompanyService {
  constructor() {
    this.repository = CompanyRepository
  }

  async register(company) {
    try {
      const response = await this.repository.create(company)
      return response.data
    } catch (e) {
      throw toRequestError(e)
    }
  }

  async getCompanyByUser(user) {
    try {
      let response = await this.repository.get(user)
      if (response.status === 200 || response.status === 201) {
        return response.data.data
      } else {
        return new ErrorHandler(response.error, "http", response.status)
      }
    } catch (e) {
      let erorMessage = e.response.data.message
      return new ErrorHandler(erorMessage, "http")
    }
  }
}
