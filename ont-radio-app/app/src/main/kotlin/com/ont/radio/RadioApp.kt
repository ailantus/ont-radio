package com.ont.radio

import android.app.Application
import com.ont.radio.api.Api

class RadioApp : Application() {
    lateinit var api: Api
        private set

    override fun onCreate() {
        super.onCreate()
        api = Api(this)
    }

    companion object {
        const val DEFAULT_BASE_URL = "https://ont-radio.rf.gd"
    }
}
