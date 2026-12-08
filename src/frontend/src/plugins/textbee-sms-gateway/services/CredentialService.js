import CredentialRepository from "../repositories/CredentialRepository.js"

import { ErrorHandler } from "@/Helpers/ErrorHandler.js"
import {
  convertObjectKeysToCamelCase,
  convertObjectKeysToSnakeCase,
} from "@/Helpers/Utils.js"

export class CredentialService {
  constructor() {
    this.repository = CredentialRepository
    this.credential = {
      id: null,
      apiKey: null,
      deviceId: null,
      webhookSecret: null,
      routes: [],
    }
    this.devices = []
  }

  async getCredential() {
    try {
      const { data, status, error } = await this.repository.get()
      if (status !== 200) return new ErrorHandler(error, "http", status)
      this.credential = this.fromResponse(data.data)

      return this.credential
    } catch (e) {
      return new ErrorHandler(e.response?.data?.message ?? e.message, "http")
    }
  }

  async updateCredential() {
    try {
      const params = convertObjectKeysToSnakeCase(this.credential)
      const { data, status, error } = await this.repository.update(params)
      if (status !== 200) return new ErrorHandler(error, "http", status)
      this.credential = this.fromResponse(data.data)

      return this.credential
    } catch (e) {
      return new ErrorHandler(e.response?.data?.message ?? e.message, "http")
    }
  }

  async loadDevices() {
    try {
      const { data } = await this.repository.devices(this.credential.apiKey)
      this.devices = data.data.map(convertObjectKeysToCamelCase)

      return this.devices
    } catch (e) {
      return new ErrorHandler(e.response?.data?.message ?? e.message, "http")
    }
  }

  addRoute() {
    this.credential.routes.push({
      prefixes: [],
      deviceId: null,
      simSlotIndex: null,
    })
  }

  removeRoute(index) {
    this.credential.routes.splice(index, 1)
  }

  fromResponse(credential) {
    const converted = convertObjectKeysToCamelCase(credential)

    return { ...converted, routes: converted.routes ?? [] }
  }
}
