import CredentialRepository from "../repositories/CredentialRepository.js"

import { ErrorHandler } from "@/Helpers/ErrorHandler.js"

export class CredentialService {
  constructor() {
    this.repository = CredentialRepository
    this.credential = {
      id: null,
      apiUrl: null,
      secretKey: null,
      sgc: null,
      ti: null,
      krn: null,
    }
  }
  fromJson(credentialData) {
    this.credential = {
      id: credentialData.id,
      apiUrl: credentialData.api_url,
      secretKey: credentialData.secret_key,
      sgc: credentialData.sgc,
      ti: credentialData.ti,
      krn: credentialData.krn,
    }
    return this.credential
  }
  toJson() {
    return {
      api_url: this.credential.apiUrl,
      secret_key: this.credential.secretKey,
      sgc: this.credential.sgc,
      ti: this.credential.ti,
      krn: this.credential.krn,
    }
  }
  async getCredential() {
    try {
      let response = await this.repository.get()
      if (response.status === 200) {
        return this.fromJson(response.data.data)
      } else {
        return new ErrorHandler(response.error, "http", response.status)
      }
    } catch (e) {
      let errorMessage = e.response.data.message
      return new ErrorHandler(errorMessage, "http")
    }
  }
  async updateCredential() {
    try {
      let response = await this.repository.put(this.toJson())
      if (response.status === 200 || response.status === 201) {
        return this.fromJson(response.data.data)
      } else {
        return new ErrorHandler(response.error, "http", response.status)
      }
    } catch (e) {
      let errorMessage = e.response.data.message
      return new ErrorHandler(errorMessage, "http")
    }
  }
}
