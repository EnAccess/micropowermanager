import OpenPaygoRepository from "../repositories/OpenPaygoRepository.js"

import { ErrorHandler } from "@/Helpers/ErrorHandler.js"
import { convertObjectKeysToCamelCase } from "@/Helpers/Utils.js"

export class OpenPaygoService {
  constructor() {
    this.repository = OpenPaygoRepository
  }

  async registerDevice(registration) {
    try {
      const { data } = await this.repository.registerDevice({
        serial_number: registration.serialNumber,
        appliance_id: registration.applianceId,
        secretKeyHex: registration.secretKeyHex,
        startingCode: registration.startingCode,
        nextCounter: registration.nextCounter,
        timeDivider: registration.timeDivider,
      })

      return convertObjectKeysToCamelCase(data.data)
    } catch (error) {
      const validationErrors = error.response?.data?.errors
      const errorMessage = validationErrors
        ? Object.values(validationErrors).flat().join(" ")
        : error.response?.data?.message || error.message

      return new ErrorHandler(errorMessage, "http")
    }
  }
}
